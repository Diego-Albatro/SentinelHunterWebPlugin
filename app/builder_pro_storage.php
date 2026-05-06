<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_validator.php';

function builder_pro_normalize_slug(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug) ?: '';
    $slug = trim($slug, '_-');
    $slug = substr($slug, 0, 100);

    return $slug !== '' ? $slug : 'home';
}

function builder_pro_table_available(): bool
{
    static $available = null;
    if (is_bool($available)) {
        return $available;
    }

    try {
        $stmt = db()->query("SHOW TABLES LIKE 'builder_pages'");
        $available = (bool)$stmt->fetchColumn();
    } catch (Throwable) {
        $available = false;
    }

    return $available;
}

function builder_pro_load_sample_page(): array
{
    $samplePath = dirname(__DIR__) . '/examples/builder_pro_sample_page.json';
    if (is_file($samplePath)) {
        try {
            $json = file_get_contents($samplePath);
            if (is_string($json)) {
                $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                if (builder_pro_validate_page_json($data) === []) {
                    return $data;
                }
            }
        } catch (Throwable) {
            // Fall through to the in-code sample so Builder Pro can still open.
        }
    }

    return builder_pro_sample_page();
}

function builder_pro_page_for_slug(string $slug, array $page): array
{
    $slug = builder_pro_normalize_slug($slug);
    $page['page'] = is_array($page['page'] ?? null) ? $page['page'] : [];
    $page['page']['slug'] = $slug;
    if (!isset($page['page']['title']) || !is_string($page['page']['title']) || trim($page['page']['title']) === '') {
        $page['page']['title'] = ucwords(str_replace('_', ' ', $slug));
    }

    return $page;
}

function builder_pro_load_page(string $slug): array
{
    $slug = builder_pro_normalize_slug($slug);
    if (!builder_pro_table_available()) {
        return [
            'ok' => true,
            'source' => 'sample',
            'saved' => false,
            'warning' => 'builder_pages table is not installed; running in sample mode',
            'page' => builder_pro_page_for_slug($slug, builder_pro_load_sample_page()),
        ];
    }

    try {
        $stmt = db()->prepare('SELECT page_slug, builder_json, status, updated_at FROM builder_pages WHERE page_slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            $data = json_decode((string)$row['builder_json'], true, 512, JSON_THROW_ON_ERROR);
            $errors = builder_pro_validate_page_json($data);
            if ($errors !== []) {
                return [
                    'ok' => false,
                    'source' => 'database',
                    'saved' => true,
                    'warning' => '',
                    'page' => null,
                    'errors' => $errors,
                ];
            }

            return [
                'ok' => true,
                'source' => 'database',
                'saved' => true,
                'warning' => '',
                'page' => $data,
                'status' => (string)($row['status'] ?? 'draft'),
                'updated_at' => (string)($row['updated_at'] ?? ''),
            ];
        }
    } catch (Throwable) {
        return [
            'ok' => true,
            'source' => 'sample',
            'saved' => false,
            'warning' => 'Builder Pro storage is unavailable; running in sample mode',
            'page' => builder_pro_page_for_slug($slug, builder_pro_load_sample_page()),
        ];
    }

    return [
        'ok' => true,
        'source' => 'sample',
        'saved' => false,
        'warning' => 'No Builder Pro page exists for this slug; using the sample page',
        'page' => builder_pro_page_for_slug($slug, builder_pro_load_sample_page()),
    ];
}

function builder_pro_decode_json(mixed $json): array
{
    if (is_array($json)) {
        return ['ok' => true, 'data' => $json, 'errors' => []];
    }

    if (!is_string($json)) {
        return ['ok' => false, 'data' => null, 'errors' => ['Builder JSON must be a JSON string or array.']];
    }

    try {
        return ['ok' => true, 'data' => json_decode($json, true, 512, JSON_THROW_ON_ERROR), 'errors' => []];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'errors' => ['Builder JSON is not valid JSON.']];
    }
}

function builder_pro_save_page(string $slug, mixed $json, string $status = 'draft'): array
{
    $slug = builder_pro_normalize_slug($slug);
    $status = in_array($status, ['draft', 'published', 'archived'], true) ? $status : 'draft';
    $decoded = builder_pro_decode_json($json);
    if (!$decoded['ok']) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder JSON is invalid.', 'errors' => $decoded['errors']];
    }

    $data = $decoded['data'];
    $data = builder_pro_page_for_slug($slug, is_array($data) ? $data : []);
    $data['page']['status'] = $status;
    $errors = builder_pro_validate_page_json($data);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder JSON failed validation.', 'errors' => $errors];
    }

    if (!builder_pro_table_available()) {
        return [
            'ok' => true,
            'saved' => false,
            'message' => 'Builder JSON is valid, but builder_pages table is not installed; running in sample mode.',
            'warning' => 'builder_pages table is not installed; running in sample mode',
            'page' => $data,
        ];
    }

    try {
        $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = db()->prepare(
            'INSERT INTO builder_pages (page_slug, builder_json, status, created_at, updated_at)
             VALUES (:slug, :json, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE builder_json = VALUES(builder_json), status = VALUES(status), updated_at = UTC_TIMESTAMP()'
        );
        $stmt->execute([':slug' => $slug, ':json' => $payload, ':status' => $status]);

        return ['ok' => true, 'saved' => true, 'message' => 'Builder page saved.', 'page' => $data];
    } catch (Throwable) {
        return [
            'ok' => false,
            'saved' => false,
            'message' => 'Builder Pro storage could not save the page.',
            'errors' => ['Storage write failed.'],
        ];
    }
}
