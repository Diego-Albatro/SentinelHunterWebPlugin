<?php
declare(strict_types=1);

function admin_plan_billing_types(): array
{
    return ['one_time', 'manual', 'monthly', 'yearly'];
}

function admin_plans_all(): array
{
    $stmt = db()->prepare(
        'SELECT id, code, name, description, price_min_usd, price_max_usd, billing_type, target_limit, device_limit, is_active, sort_order, created_at, updated_at
         FROM plans
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_plan_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, code, name, description, price_min_usd, price_max_usd, billing_type, target_limit, device_limit, is_active, sort_order, created_at, updated_at
         FROM plans
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $plan = $stmt->fetch();

    return is_array($plan) ? $plan : null;
}

function admin_plan_validate(array $input): array
{
    $data = [
        'code' => strtolower(trim((string)($input['code'] ?? ''))),
        'name' => trim((string)($input['name'] ?? '')),
        'description' => trim((string)($input['description'] ?? '')),
        'price_min_usd' => admin_parse_nullable_decimal($input['price_min_usd'] ?? ''),
        'price_max_usd' => admin_parse_nullable_decimal($input['price_max_usd'] ?? ''),
        'billing_type' => trim((string)($input['billing_type'] ?? 'manual')),
        'target_limit' => admin_parse_nullable_int($input['target_limit'] ?? ''),
        'device_limit' => admin_parse_required_int($input['device_limit'] ?? '1', 1),
        'is_active' => isset($input['is_active']) && (string)$input['is_active'] === '1' ? 1 : 0,
        'sort_order' => admin_parse_required_int($input['sort_order'] ?? '0', 0),
    ];

    $errors = [];
    if ($data['code'] === '' || preg_match('/^[a-z0-9_-]+$/', $data['code']) !== 1) {
        $errors[] = 'Plan code must use lowercase letters, numbers, underscores, or hyphens.';
    }

    $errors = array_merge($errors, validate_required($data['name'], 'Plan name'));
    $errors = array_merge($errors, validate_string_length($data['name'], 'Plan name', 2, 160));
    $errors = array_merge($errors, validate_string_length($data['description'], 'Description', 0, 4000));

    if (!in_array($data['billing_type'], admin_plan_billing_types(), true)) {
        $errors[] = 'Billing type is invalid.';
    }

    foreach (['price_min_usd' => 'Minimum price', 'price_max_usd' => 'Maximum price'] as $field => $label) {
        if ($data[$field] === false) {
            $errors[] = $label . ' must be empty or a non-negative number.';
        }
    }

    if ($data['price_min_usd'] !== null && $data['price_max_usd'] !== null && $data['price_min_usd'] > $data['price_max_usd']) {
        $errors[] = 'Minimum price cannot be greater than maximum price.';
    }

    foreach (['target_limit' => 'Target limit', 'device_limit' => 'Device limit', 'sort_order' => 'Sort order'] as $field => $label) {
        if ($data[$field] === false) {
            $errors[] = $label . ' must be a non-negative integer.';
        }
    }

    return [$errors, $data];
}

function admin_create_plan(array $data, int $adminId): int
{
    $stmt = db()->prepare(
        'INSERT INTO plans (code, name, description, price_min_usd, price_max_usd, billing_type, target_limit, device_limit, is_active, sort_order, created_at, updated_at)
         VALUES (:code, :name, :description, :price_min_usd, :price_max_usd, :billing_type, :target_limit, :device_limit, :is_active, :sort_order, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute(admin_plan_params($data));
    $planId = (int)db()->lastInsertId();

    audit_log('admin.plan.created', ['plan_id' => $planId, 'code' => $data['code']], 'admin', null, $adminId);

    return $planId;
}

function admin_update_plan(int $id, array $data, int $adminId): void
{
    $params = admin_plan_params($data);
    $params[':id'] = $id;

    $stmt = db()->prepare(
        'UPDATE plans
         SET code = :code, name = :name, description = :description, price_min_usd = :price_min_usd,
             price_max_usd = :price_max_usd, billing_type = :billing_type, target_limit = :target_limit,
             device_limit = :device_limit, is_active = :is_active, sort_order = :sort_order, updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute($params);

    audit_log('admin.plan.updated', ['plan_id' => $id, 'code' => $data['code']], 'admin', null, $adminId);
}

function admin_set_plan_active(int $id, int $isActive, int $adminId): void
{
    $stmt = db()->prepare('UPDATE plans SET is_active = :is_active, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':is_active' => $isActive === 1 ? 1 : 0, ':id' => $id]);

    audit_log('admin.plan.status_changed', ['plan_id' => $id, 'is_active' => $isActive === 1 ? 1 : 0], 'admin', null, $adminId);
}

function admin_plan_params(array $data): array
{
    return [
        ':code' => $data['code'],
        ':name' => $data['name'],
        ':description' => $data['description'] !== '' ? $data['description'] : null,
        ':price_min_usd' => $data['price_min_usd'],
        ':price_max_usd' => $data['price_max_usd'],
        ':billing_type' => $data['billing_type'],
        ':target_limit' => $data['target_limit'],
        ':device_limit' => $data['device_limit'],
        ':is_active' => $data['is_active'],
        ':sort_order' => $data['sort_order'],
    ];
}

function admin_parse_nullable_decimal(mixed $value): null|float|false
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    if (!is_numeric($value) || (float)$value < 0) {
        return false;
    }

    return round((float)$value, 2);
}

function admin_parse_nullable_int(mixed $value): null|int|false
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    return admin_parse_required_int($value, 0);
}

function admin_parse_required_int(mixed $value, int $default): int|false
{
    $value = trim((string)$value);
    if ($value === '') {
        return $default;
    }

    if (preg_match('/^\d+$/', $value) !== 1) {
        return false;
    }

    return (int)$value;
}
