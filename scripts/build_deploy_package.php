<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/deploy_package_manifest.php';

$basePath = dirname(__DIR__);
$timestamp = gmdate('Ymd_His');
$buildRoot = $basePath . '/deploy_builds';
$packageName = 'sentinelhunter_site_' . $timestamp;
$packageRoot = $buildRoot . '/' . $packageName;
$warnings = [];
$failures = [];

function deploy_pass(string $message): void
{
    echo 'PASS ' . $message . PHP_EOL;
}

function deploy_fail(array &$failures, string $message): void
{
    echo 'FAIL ' . $message . PHP_EOL;
    $failures[] = $message;
}

function deploy_normalize_path(string $path): string
{
    return str_replace('\\', '/', $path);
}

function deploy_should_exclude(string $relativePath, bool $isDir): bool
{
    $path = deploy_normalize_path($relativePath);
    $name = basename($path);
    $first = explode('/', $path)[0] ?? $path;

    if (in_array($first, ['.git', 'deploy_builds', 'node_modules', 'vendor', 'logs', 'tmp', 'cache', '.venv', 'venv', '__pycache__'], true)) {
        return true;
    }

    if (in_array($name, ['.env', '.env.backup', '.gitignore', 'login_cookies.txt', 'login_page.html', 'login_result.html', 'csrf.txt'], true)) {
        return true;
    }

    if ($isDir && in_array($name, ['.git', 'node_modules', 'vendor', 'deploy_builds', '.pytest_cache'], true)) {
        return true;
    }

    foreach (['*.log', '*.sql.bak', '*.bak', '*.backup', '*.zip'] as $pattern) {
        if (fnmatch($pattern, $name)) {
            return true;
        }
    }

    return false;
}

function deploy_copy_file(string $source, string $target): void
{
    $dir = dirname($target);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Could not create package directory.');
    }

    if (!copy($source, $target)) {
        throw new RuntimeException('Could not copy package file.');
    }
}

function deploy_copy_path(string $basePath, string $relativeRoot, string $packageRoot, array &$files): void
{
    $sourceRoot = $basePath . '/' . $relativeRoot;
    if (is_file($sourceRoot)) {
        deploy_copy_file($sourceRoot, $packageRoot . '/' . $relativeRoot);
        $files[] = deploy_normalize_path($relativeRoot);
        return;
    }

    if (!is_dir($sourceRoot)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        if (!$item instanceof SplFileInfo) {
            continue;
        }

        $sourcePath = $item->getPathname();
        $relative = deploy_normalize_path($relativeRoot . '/' . substr($sourcePath, strlen($sourceRoot) + 1));
        if (deploy_should_exclude($relative, $item->isDir())) {
            if ($item->isDir()) {
                $iterator->next();
            }
            continue;
        }

        $target = $packageRoot . '/' . $relative;
        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0755, true)) {
                throw new RuntimeException('Could not create package directory.');
            }
            continue;
        }

        deploy_copy_file($sourcePath, $target);
        $files[] = $relative;
    }
}

function deploy_package_files(string $packageRoot): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($packageRoot, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if (!$item instanceof SplFileInfo || !$item->isFile()) {
            continue;
        }
        $files[] = deploy_normalize_path(substr($item->getPathname(), strlen($packageRoot) + 1));
    }
    sort($files);

    return $files;
}

function deploy_scan_package(string $packageRoot, array $files, array &$failures): void
{
    $lookup = array_fill_keys($files, true);
    foreach (deploy_manifest_required_files() as $required) {
        if (!isset($lookup[$required])) {
            deploy_fail($failures, 'required packaged file missing: ' . $required);
        }
    }

    foreach ($files as $file) {
        $normalized = deploy_normalize_path($file);
        if ($normalized === '.env' || str_contains($normalized, '/.env') || str_starts_with($normalized, '.git/') || str_contains($normalized, '/.git/')) {
            deploy_fail($failures, 'forbidden sensitive path included: ' . $normalized);
        }
    }

    $textExtensions = ['php', 'md', 'sql', 'css', 'js', 'json', 'txt', 'example', 'htaccess'];
    foreach ($files as $file) {
        $path = $packageRoot . '/' . $file;
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $basename = basename($file);
        if ($basename === '.htaccess') {
            $extension = 'htaccess';
        }
        if (!in_array($extension, $textExtensions, true) || filesize($path) > 1024 * 1024) {
            continue;
        }

        $content = (string)file_get_contents($path);
        if (preg_match_all('/SH-[A-Z0-9]{5}-[A-Z0-9]{5}-[A-Z0-9]{5}-[A-Z0-9]{5}-[A-Z0-9]{5}/', $content, $matches)) {
            foreach ($matches[0] as $match) {
                if ($match !== 'SH-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX') {
                    deploy_fail($failures, 'possible raw license key pattern found in package: ' . $file);
                    break;
                }
            }
        }

        if ($file !== '.env.example' && preg_match_all('/^(DB_PASSWORD|APP_KEY|LICENSE_HASH_SECRET|LICENSE_RESPONSE_SECRET|DEVICE_HASH_SECRET)=([^\r\n]*)$/m', $content, $secretMatches, PREG_SET_ORDER)) {
            foreach ($secretMatches as $secretMatch) {
                $value = trim((string)($secretMatch[2] ?? ''));
                $lower = strtolower($value);
                if ($value !== '' && !str_contains($lower, 'change') && !str_contains($lower, 'example') && !str_contains($lower, 'your') && $lower !== 'use-a-strong-secret') {
                    deploy_fail($failures, 'possible committed secret assignment found in package: ' . $file);
                    break;
                }
            }
        }
    }
}

function deploy_zip_package(string $packageRoot, string $zipPath, array &$warnings): bool
{
    if (!class_exists('ZipArchive')) {
        return false;
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        $warnings[] = 'ZIP creation failed; folder package was created.';
        return false;
    }

    foreach (deploy_package_files($packageRoot) as $file) {
        $zip->addFile($packageRoot . '/' . $file, $file);
    }
    $zip->close();

    return true;
}

if (!is_dir($buildRoot) && !mkdir($buildRoot, 0755, true)) {
    deploy_fail($failures, 'could not create deploy_builds directory');
}

while (is_dir($packageRoot)) {
    $packageName .= '_1';
    $packageRoot = $buildRoot . '/' . $packageName;
}

if ($failures === []) {
    mkdir($packageRoot, 0755, true);
    $files = [];
    try {
        foreach (['app', 'database', 'docs', 'public', 'scripts', '.htaccess', '.env.example', 'README.md'] as $include) {
            deploy_copy_path($basePath, $include, $packageRoot, $files);
        }

        $files = deploy_package_files($packageRoot);
        deploy_scan_package($packageRoot, $files, $failures);
        if (!class_exists('ZipArchive')) {
            $warnings[] = 'ZipArchive unavailable; folder package was created and ZIP creation was skipped.';
        }
        $manifestPath = deploy_manifest_write($packageRoot, $files, $warnings);
        $files = deploy_package_files($packageRoot);

        if ($failures === []) {
            deploy_pass('deployment folder package created: ' . $packageRoot);
            deploy_pass('deployment manifest created: ' . $manifestPath);
            $zipPath = $buildRoot . '/' . $packageName . '.zip';
            if (deploy_zip_package($packageRoot, $zipPath, $warnings)) {
                deploy_pass('deployment ZIP created: ' . $zipPath);
            } else {
                echo 'WARN ZIP creation skipped or failed.' . PHP_EOL;
            }
            deploy_pass('package validation completed without secrets or forbidden paths');
        }
    } catch (Throwable $exception) {
        deploy_fail($failures, 'package build exception: ' . $exception->getMessage());
    }
}

foreach ($warnings as $warning) {
    echo 'WARN ' . $warning . PHP_EOL;
}

if ($failures !== []) {
    fwrite(STDERR, 'Deployment package build failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS deployment package build completed.\n";
exit(0);
