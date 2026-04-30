<?php
declare(strict_types=1);

function admin_dashboard_counts(): array
{
    return [
        'customers' => admin_count_table('users'),
        'pilot_requests' => admin_count_table('pilot_review_requests'),
        'orders' => admin_count_table('orders'),
        'licenses' => admin_count_table('licenses'),
        'contact_messages' => admin_count_table('contact_messages'),
        'audit_logs' => admin_count_table('audit_logs'),
    ];
}

function admin_count_table(string $table): int
{
    $allowed = [
        'users',
        'pilot_review_requests',
        'orders',
        'licenses',
        'contact_messages',
        'audit_logs',
    ];

    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Unsupported admin count table.');
    }

    $stmt = db()->prepare('SELECT COUNT(*) AS item_count FROM ' . $table);
    $stmt->execute();

    return (int)($stmt->fetch()['item_count'] ?? 0);
}

function admin_recent_pilot_requests(int $limit = 5): array
{
    $stmt = db()->prepare(
        'SELECT id, full_name, email, target_url, status, created_at
         FROM pilot_review_requests
         ORDER BY created_at DESC
         LIMIT ' . admin_safe_limit($limit)
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_recent_orders(int $limit = 5): array
{
    $stmt = db()->prepare(
        'SELECT o.id, o.customer_email, o.customer_name, o.status, o.created_at, p.name AS plan_name
         FROM orders o
         LEFT JOIN plans p ON p.id = o.plan_id
         ORDER BY o.created_at DESC
         LIMIT ' . admin_safe_limit($limit)
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_recent_contact_messages(int $limit = 5): array
{
    $stmt = db()->prepare(
        'SELECT id, name, email, subject, created_at
         FROM contact_messages
         ORDER BY created_at DESC
         LIMIT ' . admin_safe_limit($limit)
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_recent_audit_logs(int $limit = 5): array
{
    $columns = function_exists('audit_log_table_columns') ? audit_log_table_columns() : [];
    $actionColumn = isset($columns['action']) ? 'action' : 'event';
    $actorTypeSelect = isset($columns['actor_type']) ? 'actor_type' : 'NULL';
    $actorIdSelect = isset($columns['actor_id']) ? 'actor_id' : 'NULL';

    $stmt = db()->prepare(
        'SELECT id, ' . $actionColumn . ' AS action, ' . $actorTypeSelect . ' AS actor_type, ' . $actorIdSelect . ' AS actor_id, created_at
         FROM audit_logs
         ORDER BY created_at DESC
         LIMIT ' . admin_safe_limit($limit)
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

function admin_dashboard_data(): array
{
    return [
        'counts' => admin_dashboard_counts(),
        'pilot_requests' => admin_recent_pilot_requests(),
        'orders' => admin_recent_orders(),
        'licenses' => function_exists('admin_recent_licenses') ? admin_recent_licenses() : [],
        'contact_messages' => admin_recent_contact_messages(),
        'audit_logs' => admin_recent_audit_logs(),
    ];
}

function admin_safe_limit(int $limit): int
{
    return max(1, min(20, $limit));
}
