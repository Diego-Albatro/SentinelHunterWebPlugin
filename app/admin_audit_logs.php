<?php
declare(strict_types=1);

function admin_audit_logs_list(string $action = '', string $actorType = '', int $limit = 100): array
{
    $columns = admin_audit_columns();
    $actionColumn = isset($columns['action']) ? 'action' : 'event';
    $actorTypeSelect = isset($columns['actor_type']) ? 'actor_type' : 'NULL';
    $actorIdSelect = isset($columns['actor_id']) ? 'actor_id' : 'NULL';

    $sql = 'SELECT id, ' . $actionColumn . ' AS action, ' . $actorTypeSelect . ' AS actor_type, ' . $actorIdSelect . ' AS actor_id, created_at
            FROM audit_logs
            WHERE 1 = 1';
    $params = [];

    if ($action !== '') {
        $sql .= ' AND ' . $actionColumn . ' LIKE :action';
        $params[':action'] = '%' . $action . '%';
    }

    if ($actorType !== '' && isset($columns['actor_type'])) {
        $sql .= ' AND actor_type = :actor_type';
        $params[':actor_type'] = $actorType;
    }

    $sql .= ' ORDER BY created_at DESC LIMIT ' . admin_safe_limit($limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function admin_audit_log_by_id(int $id): ?array
{
    $columns = admin_audit_columns();
    $selects = [
        'id',
        (isset($columns['action']) ? 'action' : 'event') . ' AS action',
        (isset($columns['event']) ? 'event' : (isset($columns['action']) ? 'action' : "NULL")) . ' AS event',
        (isset($columns['actor_type']) ? 'actor_type' : 'NULL') . ' AS actor_type',
        (isset($columns['actor_id']) ? 'actor_id' : 'NULL') . ' AS actor_id',
        (isset($columns['actor_identifier']) ? 'actor_identifier' : 'NULL') . ' AS actor_identifier',
        (isset($columns['ip_address_hash']) ? 'ip_address_hash' : 'NULL') . ' AS ip_address_hash',
        (isset($columns['user_agent_hash']) ? 'user_agent_hash' : 'NULL') . ' AS user_agent_hash',
        (isset($columns['context_json']) ? 'context_json' : 'NULL') . ' AS context_json',
        'created_at',
    ];

    $stmt = db()->prepare(
        'SELECT ' . implode(', ', $selects) . '
         FROM audit_logs
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $log = $stmt->fetch();

    return is_array($log) ? $log : null;
}

function admin_format_context_json(?string $json): string
{
    if ($json === null || trim($json) === '') {
        return '';
    }

    try {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $exception) {
        return $json;
    }
}

function admin_audit_columns(): array
{
    if (function_exists('audit_log_table_columns')) {
        return audit_log_table_columns();
    }

    $columns = [];
    $stmt = db()->query('DESCRIBE audit_logs');
    foreach ($stmt->fetchAll() as $row) {
        if (isset($row['Field'])) {
            $columns[(string)$row['Field']] = true;
        }
    }

    return $columns;
}
