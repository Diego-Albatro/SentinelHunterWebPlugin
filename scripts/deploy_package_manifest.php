<?php
declare(strict_types=1);

function deploy_manifest_required_files(): array
{
    return [
        '.htaccess',
        '.env.example',
        'README.md',
        'app/license_api.php',
        'database/schema.sql',
        'database/phase_cms1_schema.sql',
        'database/phase_cms5_schema.sql',
        'database/phase_cms7_schema.sql',
        'docs/final_deployment_runbook.md',
        'docs/migration_order.md',
        'public/assets/css/style.css',
        'public/assets/js/app.js',
        'public/uploads/.htaccess',
        'public/api/license/activate.php',
        'public/api/license/verify.php',
        'public/api/license/deactivate.php',
        'scripts/cms8_final_qa.php',
    ];
}

function deploy_manifest_build(string $packageRoot, array $files, array $warnings = []): array
{
    sort($files);

    return [
        'generated_at' => gmdate('c'),
        'project' => 'SentinelHunter raw PHP + MySQL website/license portal',
        'package_root' => $packageRoot,
        'included_file_count' => count($files),
        'warnings' => array_values($warnings),
        'required_files' => deploy_manifest_required_files(),
        'migration_order_reminder' => [
            'fresh_install' => [
                'database/schema.sql',
                'database/seed_phase2_plans.sql',
                'scripts/seed_admin.php',
            ],
            'existing_install' => [
                'database/phase3_schema.sql if needed',
                'database/phase_cms1_schema.sql',
                'database/phase_cms5_schema.sql',
                'database/phase_cms7_schema.sql',
                'scripts/cms1_seed_content.php',
                'scripts/cms1_smoke_test.php through scripts/cms8_final_qa.php',
            ],
        ],
        'document_root_reminder' => [
            'sentinelhunter.loopteck.com should point to public/',
            'api.loopteck.com can point to the same public/ document root',
        ],
        'files' => $files,
    ];
}

function deploy_manifest_write(string $packageRoot, array $files, array $warnings = []): string
{
    $manifest = deploy_manifest_build($packageRoot, $files, $warnings);
    $path = rtrim($packageRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'DEPLOY_MANIFEST.json';
    file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

    return $path;
}

if (PHP_SAPI === 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    $packageRoot = (string)($argv[1] ?? getcwd());
    $files = [];
    if (is_dir($packageRoot)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($packageRoot, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(rtrim($packageRoot, DIRECTORY_SEPARATOR)) + 1));
            if ($relative !== 'DEPLOY_MANIFEST.json') {
                $files[] = $relative;
            }
        }
    }

    $manifestPath = deploy_manifest_write($packageRoot, $files, []);
    echo 'Manifest written: ' . $manifestPath . PHP_EOL;
}
