<?php
declare(strict_types=1);

function audit_log(
    string $event,
    array $context = [],
    ?string $actorType = 'public',
    ?string $actorIdentifier = null,
    ?int $actorId = null
): void
{
    try {
        $pdo = db();
        $safeEvent = substr($event, 0, 120);
        $columns = audit_log_table_columns();
        $fields = [];
        $placeholders = [];
        $values = [];

        $columnValues = [
            'action' => $safeEvent,
            'event' => $safeEvent,
            'actor_type' => $actorType !== null ? substr($actorType, 0, 40) : null,
            'actor_id' => $actorId,
            'actor_identifier' => $actorIdentifier !== null ? substr($actorIdentifier, 0, 190) : null,
            'ip_address' => null,
            'user_agent' => null,
            'ip_address_hash' => hash_value(client_ip_address()),
            'user_agent_hash' => hash_value(user_agent_string()),
            'context_json' => json_encode(audit_sanitize_context($context), JSON_THROW_ON_ERROR),
        ];

        foreach ($columnValues as $column => $value) {
            if (!isset($columns[$column])) {
                continue;
            }

            $placeholder = ':' . $column;
            $fields[] = $column;
            $placeholders[] = $placeholder;
            $values[$placeholder] = $value;
        }

        if ($fields === [] || (!isset($columns['action']) && !isset($columns['event']))) {
            throw new RuntimeException('Audit log table does not contain an event column.');
        }

        $sql = 'INSERT INTO audit_logs (' . implode(', ', $fields) . ', created_at)
                VALUES (' . implode(', ', $placeholders) . ', UTC_TIMESTAMP())';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    } catch (Throwable $exception) {
        error_log('Audit log failed: ' . $exception->getMessage());
    }
}

function audit_log_table_columns(): array
{
    static $columns = null;

    if ($columns !== null) {
        return $columns;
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

function audit_sanitize_context(array $context): array
{
    $redacted = [];

    foreach ($context as $key => $value) {
        $keyString = (string)$key;
        $lowerKey = strtolower($keyString);

        if (
            str_contains($lowerKey, 'password') ||
            str_contains($lowerKey, 'secret') ||
            str_contains($lowerKey, 'token') ||
            str_contains($lowerKey, 'authorization') ||
            str_contains($lowerKey, 'cookie')
        ) {
            $redacted[$keyString] = '[redacted]';
            continue;
        }

        if (is_array($value)) {
            $redacted[$keyString] = audit_sanitize_context($value);
            continue;
        }

        if (is_scalar($value) || $value === null) {
            $redacted[$keyString] = $value;
            continue;
        }

        $redacted[$keyString] = '[unsupported]';
    }

    return $redacted;
}
