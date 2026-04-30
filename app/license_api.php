<?php
declare(strict_types=1);

function license_api_endpoint(string $action): void
{
    try {
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            api_response(license_api_error_payload('method_not_allowed', 'Use POST with a JSON body.'), 405);
        }

        if (!license_api_ip_rate_limit($action)) {
            audit_log('license_api.' . $action . '.ip_rate_limited', ['ip_limited' => true], 'api');
            api_response(license_api_error_payload('rate_limited', 'Too many requests. Please try again later.'), 429);
        }

        $request = license_api_parse_json_request();
        if (!license_api_rate_limit($action, $request)) {
            audit_log('license_api.' . $action . '.rate_limited', license_api_audit_context($request), 'api');
            api_response(license_api_error_payload('rate_limited', 'Too many requests. Please try again later.'), 429);
        }

        [$status, $payload] = match ($action) {
            'activate' => license_api_activate($request),
            'verify' => license_api_verify($request),
            'deactivate' => license_api_deactivate($request),
            default => [404, license_api_error_payload('not_found', 'Endpoint was not found.')],
        };

        api_response($payload, $status);
    } catch (Throwable $exception) {
        error_log('License API error: ' . $exception->getMessage());
        audit_log('license_api.' . $action . '.exception', ['error' => 'internal_error'], 'api');
        api_response(license_api_error_payload('service_unavailable', 'License service is temporarily unavailable.'), 500);
    }
}

function license_api_parse_json_request(): array
{
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''));
    if ($contentType === '' || !str_contains($contentType, 'application/json')) {
        api_response(license_api_error_payload('unsupported_media_type', 'Send application/json request bodies.'), 415);
    }

    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        api_response(license_api_error_payload('invalid_json', 'Request body must be valid JSON.'), 400);
    }

    try {
        $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        api_response(license_api_error_payload('invalid_json', 'Request body must be valid JSON.'), 400);
    }

    if (!is_array($decoded)) {
        api_response(license_api_error_payload('invalid_json', 'Request body must be a JSON object.'), 400);
    }

    return $decoded;
}

function license_api_activate(array $request): array
{
    $validation = license_api_validate_required($request, ['license_key', 'device_fingerprint']);
    if ($validation !== []) {
        audit_log('license_api.activate.invalid_request', $validation, 'api');
        return [400, license_api_error_payload('invalid_request', 'License key and device fingerprint are required.')];
    }

    $licenseKey = (string)$request['license_key'];
    $deviceFingerprint = (string)$request['device_fingerprint'];
    $deviceHash = hash_device_fingerprint($deviceFingerprint);
    $licenseHash = hash_license_key($licenseKey);
    $prefix = license_key_prefix($licenseKey);
    $deviceLabel = license_api_optional_string($request['device_label'] ?? null, 160);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $license = license_api_find_license_by_hash_for_update($licenseHash);
        if (!license_api_license_is_usable($license)) {
            $pdo->rollBack();
            audit_log('license_api.activate.invalid_license', ['prefix' => $prefix], 'api');
            return [403, license_api_error_payload('invalid_license', 'License is invalid or unavailable.')];
        }

        $activation = license_api_find_activation_for_update((int)$license['id'], $deviceHash);
        if ($activation !== null && (string)$activation['status'] === 'active') {
            license_api_touch_activation((int)$activation['id'], $deviceLabel);
            $pdo->commit();
            audit_log('license_api.activate.already_active', license_api_success_context($license, $deviceHash), 'api');

            return [200, license_api_activation_success_payload('already_active', $license, (int)$activation['id'])];
        }

        $activeCount = license_api_active_activation_count((int)$license['id']);
        if ($activeCount >= (int)$license['device_limit']) {
            $pdo->rollBack();
            audit_log('license_api.activate.device_limit_reached', license_api_success_context($license, $deviceHash), 'api');
            return [403, license_api_error_payload('device_limit_reached', 'Device limit has been reached.')];
        }

        if ($activation !== null) {
            $activationId = (int)$activation['id'];
            license_api_reactivate_activation($activationId, $deviceLabel);
        } else {
            $activationId = license_api_insert_activation((int)$license['id'], $deviceHash, $deviceLabel);
        }

        license_api_increment_activation_count((int)$license['id']);
        $pdo->commit();

        audit_log('license_api.activate.success', license_api_success_context($license, $deviceHash), 'api');

        return [200, license_api_activation_success_payload('activated', $license, $activationId)];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function license_api_verify(array $request): array
{
    $validation = license_api_validate_required($request, ['license_key', 'device_fingerprint']);
    if ($validation !== []) {
        audit_log('license_api.verify.invalid_request', $validation, 'api');
        return [400, license_api_error_payload('invalid_request', 'License key and device fingerprint are required.')];
    }

    $licenseKey = (string)$request['license_key'];
    $deviceHash = hash_device_fingerprint((string)$request['device_fingerprint']);
    $license = license_api_find_license_by_hash(hash_license_key($licenseKey));
    $prefix = license_key_prefix($licenseKey);

    if (!license_api_license_is_usable($license)) {
        audit_log('license_api.verify.invalid_license', ['prefix' => $prefix], 'api');
        return [403, license_api_error_payload('invalid_license', 'License is invalid or unavailable.')];
    }

    $activation = license_api_find_activation((int)$license['id'], $deviceHash);
    if ($activation === null) {
        audit_log('license_api.verify.device_not_activated', license_api_success_context($license, $deviceHash), 'api');
        return [403, license_api_error_payload('device_not_activated', 'Device is not activated for this license.')];
    }

    if ((string)$activation['status'] === 'reset') {
        audit_log('license_api.verify.device_reset', license_api_success_context($license, $deviceHash), 'api');
        return [403, license_api_error_payload('device_reset', 'Device activation was reset.')];
    }

    if ((string)$activation['status'] !== 'active') {
        audit_log('license_api.verify.device_not_activated', license_api_success_context($license, $deviceHash), 'api');
        return [403, license_api_error_payload('device_not_activated', 'Device is not activated for this license.')];
    }

    license_api_touch_activation((int)$activation['id'], null);
    audit_log('license_api.verify.valid', license_api_success_context($license, $deviceHash), 'api');

    return [200, [
        'ok' => true,
        'status' => 'valid',
        'license_status' => (string)$license['status'],
        'device_status' => 'active',
        'expires_at' => $license['expires_at'],
    ]];
}

function license_api_deactivate(array $request): array
{
    $validation = license_api_validate_required($request, ['license_key', 'device_fingerprint']);
    if ($validation !== []) {
        audit_log('license_api.deactivate.invalid_request', $validation, 'api');
        return [400, license_api_error_payload('invalid_request', 'License key and device fingerprint are required.')];
    }

    $licenseKey = (string)$request['license_key'];
    $deviceHash = hash_device_fingerprint((string)$request['device_fingerprint']);
    $licenseHash = hash_license_key($licenseKey);
    $prefix = license_key_prefix($licenseKey);

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $license = license_api_find_license_by_hash_for_update($licenseHash);
        if ($license === null) {
            $pdo->rollBack();
            audit_log('license_api.deactivate.invalid_license', ['prefix' => $prefix], 'api');
            return [403, license_api_error_payload('invalid_license', 'License is invalid or unavailable.')];
        }

        $activation = license_api_find_activation_for_update((int)$license['id'], $deviceHash);
        if ($activation !== null && (string)$activation['status'] === 'active') {
            license_api_set_activation_deactivated((int)$activation['id']);
            license_api_decrement_activation_count((int)$license['id']);
        }

        $pdo->commit();
        audit_log('license_api.deactivate.success', license_api_success_context($license, $deviceHash), 'api');

        return [200, [
            'ok' => true,
            'status' => 'deactivated',
        ]];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function license_api_find_license_by_hash(string $licenseHash): ?array
{
    $stmt = db()->prepare('SELECT * FROM licenses WHERE license_key_hash = :license_hash LIMIT 1');
    $stmt->execute([':license_hash' => $licenseHash]);
    $license = $stmt->fetch();

    return is_array($license) ? $license : null;
}

function license_api_find_license_by_hash_for_update(string $licenseHash): ?array
{
    $stmt = db()->prepare('SELECT * FROM licenses WHERE license_key_hash = :license_hash LIMIT 1 FOR UPDATE');
    $stmt->execute([':license_hash' => $licenseHash]);
    $license = $stmt->fetch();

    return is_array($license) ? $license : null;
}

function license_api_find_activation(int $licenseId, string $deviceHash): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM license_activations
         WHERE license_id = :license_id AND device_fingerprint_hash = :device_hash
         LIMIT 1'
    );
    $stmt->execute([':license_id' => $licenseId, ':device_hash' => $deviceHash]);
    $activation = $stmt->fetch();

    return is_array($activation) ? $activation : null;
}

function license_api_find_activation_for_update(int $licenseId, string $deviceHash): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM license_activations
         WHERE license_id = :license_id AND device_fingerprint_hash = :device_hash
         LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([':license_id' => $licenseId, ':device_hash' => $deviceHash]);
    $activation = $stmt->fetch();

    return is_array($activation) ? $activation : null;
}

function license_api_license_is_usable(?array $license): bool
{
    if ($license === null || (string)$license['status'] !== 'active') {
        return false;
    }

    $expiresAt = $license['expires_at'] ?? null;
    if ($expiresAt !== null && trim((string)$expiresAt) !== '' && strtotime((string)$expiresAt) !== false) {
        return strtotime((string)$expiresAt) >= time();
    }

    return true;
}

function license_api_active_activation_count(int $licenseId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM license_activations WHERE license_id = :license_id AND status = 'active'");
    $stmt->execute([':license_id' => $licenseId]);

    return (int)$stmt->fetchColumn();
}

function license_api_touch_activation(int $activationId, ?string $deviceLabel): void
{
    if ($deviceLabel !== null && $deviceLabel !== '') {
        $stmt = db()->prepare('UPDATE license_activations SET device_label = :device_label, last_seen_at = UTC_TIMESTAMP() WHERE id = :id');
        $stmt->execute([':device_label' => $deviceLabel, ':id' => $activationId]);
        return;
    }

    $stmt = db()->prepare('UPDATE license_activations SET last_seen_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':id' => $activationId]);
}

function license_api_insert_activation(int $licenseId, string $deviceHash, ?string $deviceLabel): int
{
    $stmt = db()->prepare(
        'INSERT INTO license_activations (license_id, device_fingerprint_hash, device_label, activated_at, last_seen_at, status)
         VALUES (:license_id, :device_hash, :device_label, UTC_TIMESTAMP(), UTC_TIMESTAMP(), :status)'
    );
    $stmt->execute([
        ':license_id' => $licenseId,
        ':device_hash' => $deviceHash,
        ':device_label' => $deviceLabel,
        ':status' => 'active',
    ]);

    return (int)db()->lastInsertId();
}

function license_api_reactivate_activation(int $activationId, ?string $deviceLabel): void
{
    $stmt = db()->prepare(
        'UPDATE license_activations
         SET status = :status, device_label = COALESCE(:device_label, device_label), activated_at = UTC_TIMESTAMP(),
             last_seen_at = UTC_TIMESTAMP(), deactivated_at = NULL, reset_at = NULL
         WHERE id = :id'
    );
    $stmt->execute([
        ':status' => 'active',
        ':device_label' => $deviceLabel,
        ':id' => $activationId,
    ]);
}

function license_api_set_activation_deactivated(int $activationId): void
{
    $stmt = db()->prepare(
        'UPDATE license_activations
         SET status = :status, deactivated_at = UTC_TIMESTAMP(), last_seen_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([':status' => 'deactivated', ':id' => $activationId]);
}

function license_api_increment_activation_count(int $licenseId): void
{
    $stmt = db()->prepare('UPDATE licenses SET activation_count = activation_count + 1, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':id' => $licenseId]);
}

function license_api_decrement_activation_count(int $licenseId): void
{
    $stmt = db()->prepare(
        'UPDATE licenses
         SET activation_count = CASE WHEN activation_count > 0 THEN activation_count - 1 ELSE 0 END,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([':id' => $licenseId]);
}

function license_api_activation_success_payload(string $status, array $license, int $activationId): array
{
    return [
        'ok' => true,
        'status' => $status,
        'license_status' => (string)$license['status'],
        'device_status' => 'active',
        'activation_id' => $activationId,
        'device_limit' => (int)$license['device_limit'],
        'expires_at' => $license['expires_at'],
    ];
}

function license_api_validate_required(array $request, array $fields): array
{
    $errors = [];
    foreach ($fields as $field) {
        $value = $request[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[$field] = 'required';
        }
    }

    return $errors;
}

function license_api_optional_string(mixed $value, int $maxLength): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);
    if ($value === '') {
        return null;
    }

    return substr($value, 0, $maxLength);
}

function hash_device_fingerprint(string $deviceFingerprint): string
{
    return hash_hmac('sha256', trim($deviceFingerprint), license_api_device_hash_secret());
}

function license_api_rate_limit(string $action, array $request): bool
{
    $licenseKey = isset($request['license_key']) && is_string($request['license_key']) ? $request['license_key'] : '';
    $prefix = $licenseKey !== '' ? license_key_prefix($licenseKey) : 'missing';
    $identifier = client_ip_address() . '|license_api|' . $prefix;

    return rate_limit_attempt('license_api_' . $action, $identifier, 40, 300);
}

function license_api_ip_rate_limit(string $action): bool
{
    return rate_limit_attempt('license_api_' . $action . '_ip', client_ip_address(), 120, 300);
}

function license_api_audit_context(array $request): array
{
    $context = [];
    if (isset($request['license_key']) && is_string($request['license_key']) && trim($request['license_key']) !== '') {
        $context['license_prefix'] = license_key_prefix($request['license_key']);
    }

    if (isset($request['device_fingerprint']) && is_string($request['device_fingerprint']) && trim($request['device_fingerprint']) !== '') {
        $context['device_hash_prefix'] = substr(hash_device_fingerprint($request['device_fingerprint']), 0, 12);
    }

    return $context;
}

function license_api_success_context(array $license, string $deviceHash): array
{
    return [
        'license_id' => (int)$license['id'],
        'license_prefix' => (string)($license['license_key_prefix'] ?? ''),
        'device_hash_prefix' => substr($deviceHash, 0, 12),
    ];
}

function license_api_error_payload(string $code, string $message): array
{
    return [
        'ok' => false,
        'error' => $code,
        'message' => $message,
    ];
}

function api_response(array $payload, int $http_status = 200): void
{
    $payload['server_time'] = $payload['server_time'] ?? gmdate('c');
    try {
        $payload['signature'] = sign_license_response($payload);
    } catch (Throwable $exception) {
        error_log('License API response signing failed: ' . $exception->getMessage());
        $http_status = 500;
        $payload = [
            'ok' => false,
            'error' => 'server_configuration_error',
            'message' => 'License service is temporarily unavailable.',
            'server_time' => gmdate('c'),
            'signature' => '',
        ];
    }

    if (!headers_sent()) {
        http_response_code($http_status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
    }

    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function sign_license_response(array $payload): string
{
    unset($payload['signature']);
    license_api_sort_recursive($payload);

    return hash_hmac(
        'sha256',
        json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        license_api_response_secret()
    );
}

function license_api_sort_recursive(array &$value): void
{
    foreach ($value as &$child) {
        if (is_array($child)) {
            license_api_sort_recursive($child);
        }
    }
    unset($child);

    if (array_keys($value) !== range(0, count($value) - 1)) {
        ksort($value);
    }
}

function license_api_response_secret(): string
{
    return license_api_required_secret('license_response_secret', 'LICENSE_RESPONSE_SECRET', 'sentinelhunter-local-response-secret');
}

function license_api_device_hash_secret(): string
{
    return license_api_required_secret('device_hash_secret', 'DEVICE_HASH_SECRET', 'sentinelhunter-local-device-secret');
}

function license_api_required_secret(string $configKey, string $label, string $localSalt): string
{
    $config = sh_config();
    $secret = trim((string)($config[$configKey] ?? ''));
    if ($secret !== '') {
        return $secret;
    }

    if (($config['app_env'] ?? 'local') === 'production') {
        throw new RuntimeException($label . ' is required in production.');
    }

    return hash('sha256', BASE_PATH . '|' . $localSalt);
}
