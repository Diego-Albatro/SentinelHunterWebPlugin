<?php
declare(strict_types=1);

function admin_license_statuses(): array
{
    return ['active', 'inactive', 'revoked', 'expired'];
}

function admin_activation_statuses(): array
{
    return ['active', 'deactivated', 'reset'];
}

function admin_licenses_list(string $search = '', string $status = '', int $planId = 0, int $limit = 100): array
{
    $sql = 'SELECT l.id, l.license_key_prefix, l.status, l.device_limit, l.activation_count, l.expires_at, l.created_at,
                   u.email AS user_email, o.customer_email AS order_customer_email, p.name AS plan_name, p.code AS plan_code
            FROM licenses l
            LEFT JOIN users u ON u.id = l.user_id
            LEFT JOIN orders o ON o.id = l.order_id
            LEFT JOIN plans p ON p.id = l.plan_id
            WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (l.license_key_prefix LIKE :search OR u.email LIKE :search OR o.customer_email LIKE :search OR p.name LIKE :search OR p.code LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($status !== '') {
        $sql .= ' AND l.status = :status';
        $params[':status'] = $status;
    }

    if ($planId > 0) {
        $sql .= ' AND l.plan_id = :plan_id';
        $params[':plan_id'] = $planId;
    }

    $sql .= ' ORDER BY l.created_at DESC LIMIT ' . admin_safe_limit($limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function admin_recent_licenses(int $limit = 5): array
{
    return admin_licenses_list('', '', 0, $limit);
}

function admin_license_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT l.*, u.email AS user_email, u.full_name AS user_full_name, o.customer_email AS order_customer_email,
                o.customer_name AS order_customer_name, o.status AS order_status, p.name AS plan_name, p.code AS plan_code
         FROM licenses l
         LEFT JOIN users u ON u.id = l.user_id
         LEFT JOIN orders o ON o.id = l.order_id
         LEFT JOIN plans p ON p.id = l.plan_id
         WHERE l.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $license = $stmt->fetch();

    return is_array($license) ? $license : null;
}

function admin_license_activations(int $licenseId): array
{
    $stmt = db()->prepare(
        'SELECT id, license_id, device_fingerprint_hash, device_label, activated_at, last_seen_at, deactivated_at, reset_at, status
         FROM license_activations
         WHERE license_id = :license_id
         ORDER BY activated_at DESC, id DESC'
    );
    $stmt->execute([':license_id' => $licenseId]);

    return $stmt->fetchAll();
}

function admin_license_activation_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT a.id, a.license_id, a.device_fingerprint_hash, a.device_label, a.activated_at, a.last_seen_at,
                a.deactivated_at, a.reset_at, a.status, l.license_key_prefix, l.status AS license_status
         FROM license_activations a
         INNER JOIN licenses l ON l.id = a.license_id
         WHERE a.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $activation = $stmt->fetch();

    return is_array($activation) ? $activation : null;
}

function admin_license_form_options(): array
{
    return [
        'users' => admin_license_option_rows('users', 'email', 'full_name'),
        'orders' => admin_license_order_options(),
        'plans' => admin_license_plan_options(),
    ];
}

function admin_license_option_rows(string $table, string $primaryLabel, string $secondaryLabel): array
{
    $allowed = ['users'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Unsupported option table.');
    }

    $stmt = db()->prepare(
        'SELECT id, ' . $primaryLabel . ' AS primary_label, ' . $secondaryLabel . ' AS secondary_label
         FROM ' . $table . '
         ORDER BY created_at DESC
         LIMIT 200'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_license_order_options(): array
{
    $stmt = db()->prepare(
        'SELECT id, customer_email AS primary_label, customer_name AS secondary_label
         FROM orders
         ORDER BY created_at DESC
         LIMIT 200'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_license_plan_options(): array
{
    $stmt = db()->prepare(
        'SELECT id, code, name, device_limit
         FROM plans
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_validate_license_create(array $input): array
{
    $data = admin_license_base_data($input);
    $errors = admin_license_base_errors($data);

    foreach (['user_id' => 'users', 'order_id' => 'orders', 'plan_id' => 'plans'] as $field => $table) {
        if ($data[$field] !== null && !admin_license_record_exists($table, (int)$data[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' does not exist.';
        }
    }

    if ($data['device_limit'] === null && $data['plan_id'] !== null) {
        $data['device_limit'] = admin_license_plan_device_limit((int)$data['plan_id']);
    }

    if ($data['device_limit'] === null) {
        $data['device_limit'] = 1;
    }

    return [$errors, $data];
}

function admin_validate_license_update(array $input): array
{
    $data = [
        'status' => trim((string)($input['status'] ?? 'active')),
        'device_limit' => admin_license_required_int($input['device_limit'] ?? '1', 1),
        'expires_at' => admin_license_parse_date($input['expires_at'] ?? ''),
    ];

    return [admin_license_base_errors($data), $data];
}

function admin_license_base_data(array $input): array
{
    return [
        'user_id' => admin_license_nullable_int($input['user_id'] ?? ''),
        'order_id' => admin_license_nullable_int($input['order_id'] ?? ''),
        'plan_id' => admin_license_nullable_int($input['plan_id'] ?? ''),
        'status' => trim((string)($input['status'] ?? 'active')),
        'device_limit' => admin_license_required_int($input['device_limit'] ?? '', 0),
        'expires_at' => admin_license_parse_date($input['expires_at'] ?? ''),
    ];
}

function admin_license_base_errors(array $data): array
{
    $errors = [];

    if (isset($data['status']) && !in_array($data['status'], admin_license_statuses(), true)) {
        $errors[] = 'License status is invalid.';
    }

    if (
        array_key_exists('device_limit', $data) &&
        ($data['device_limit'] === false || ($data['device_limit'] !== null && (int)$data['device_limit'] < 1))
    ) {
        $errors[] = 'Device limit must be an integer of at least 1.';
    }

    if (array_key_exists('expires_at', $data) && $data['expires_at'] === false) {
        $errors[] = 'Expiration date must be a valid date.';
    }

    foreach (['user_id' => 'User', 'order_id' => 'Order', 'plan_id' => 'Plan'] as $field => $label) {
        if (array_key_exists($field, $data) && $data[$field] === false) {
            $errors[] = $label . ' selection is invalid.';
        }
    }

    return $errors;
}

function admin_create_license(array $data, int $adminId): array
{
    $rawKey = generate_license_key();
    $prefix = license_key_prefix($rawKey);
    $hash = hash_license_key($rawKey);

    $stmt = db()->prepare(
        'INSERT INTO licenses (user_id, order_id, plan_id, license_key_hash, license_key_prefix, status, device_limit, activation_count, expires_at, created_at, updated_at)
         VALUES (:user_id, :order_id, :plan_id, :license_key_hash, :license_key_prefix, :status, :device_limit, 0, :expires_at, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':user_id' => $data['user_id'],
        ':order_id' => $data['order_id'],
        ':plan_id' => $data['plan_id'],
        ':license_key_hash' => $hash,
        ':license_key_prefix' => $prefix,
        ':status' => $data['status'],
        ':device_limit' => $data['device_limit'],
        ':expires_at' => $data['expires_at'],
    ]);

    $licenseId = (int)db()->lastInsertId();
    audit_log('admin.license.created', ['license_id' => $licenseId, 'prefix' => $prefix], 'admin', null, $adminId);

    return [
        'id' => $licenseId,
        'license_key' => $rawKey,
        'license_key_prefix' => $prefix,
    ];
}

function admin_update_license(int $id, array $data, int $adminId): array
{
    $errors = admin_license_base_errors($data);
    if ($errors !== []) {
        return $errors;
    }

    $stmt = db()->prepare(
        'UPDATE licenses
         SET status = :status, device_limit = :device_limit, expires_at = :expires_at, updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':status' => $data['status'],
        ':device_limit' => $data['device_limit'],
        ':expires_at' => $data['expires_at'],
        ':id' => $id,
    ]);

    audit_log('admin.license.updated', ['license_id' => $id, 'status' => $data['status']], 'admin', null, $adminId);

    return [];
}

function admin_update_activation_status(int $activationId, string $status, int $adminId): array
{
    if (!in_array($status, ['deactivated', 'reset'], true)) {
        return ['Activation action is invalid.'];
    }

    $activation = admin_license_activation_by_id($activationId);
    if ($activation === null) {
        return ['Activation was not found.'];
    }

    $field = $status === 'reset' ? 'reset_at' : 'deactivated_at';
    $stmt = db()->prepare('UPDATE license_activations SET status = :status, ' . $field . ' = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':status' => $status, ':id' => $activationId]);

    if ((string)$activation['status'] === 'active') {
        $decrement = db()->prepare(
            'UPDATE licenses
             SET activation_count = CASE WHEN activation_count > 0 THEN activation_count - 1 ELSE 0 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :license_id'
        );
        $decrement->execute([':license_id' => (int)$activation['license_id']]);
    }

    audit_log(
        'admin.license_activation.' . $status,
        ['activation_id' => $activationId, 'license_id' => (int)$activation['license_id']],
        'admin',
        null,
        $adminId
    );

    return [];
}

function admin_license_record_exists(string $table, int $id): bool
{
    $allowed = ['users', 'orders', 'plans'];
    if (!in_array($table, $allowed, true) || $id <= 0) {
        return false;
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE id = :id');
    $stmt->execute([':id' => $id]);

    return (int)$stmt->fetchColumn() > 0;
}

function admin_license_plan_device_limit(int $planId): int
{
    $stmt = db()->prepare('SELECT device_limit FROM plans WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $planId]);
    $value = $stmt->fetchColumn();

    return max(1, (int)($value ?: 1));
}

function admin_license_nullable_int(mixed $value): null|int|false
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    if (preg_match('/^\d+$/', $value) !== 1 || (int)$value < 1) {
        return false;
    }

    return (int)$value;
}

function admin_license_required_int(mixed $value, int $default): int|false|null
{
    $value = trim((string)$value);
    if ($value === '') {
        return $default > 0 ? $default : null;
    }

    if (preg_match('/^\d+$/', $value) !== 1 || (int)$value < 1) {
        return false;
    }

    return (int)$value;
}

function admin_license_parse_date(mixed $value): null|string|false
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    if (!$date instanceof DateTimeImmutable || $date->format('Y-m-d') !== $value) {
        return false;
    }

    return $date->format('Y-m-d 23:59:59');
}

function admin_license_date_for_input(mixed $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    return substr($value, 0, 10);
}

function admin_mask_device_hash(?string $hash): string
{
    $hash = trim((string)$hash);
    if ($hash === '') {
        return 'unknown';
    }

    return substr($hash, 0, 12) . '...' . substr($hash, -8);
}
