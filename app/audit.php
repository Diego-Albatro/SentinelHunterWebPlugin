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
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (action, event, actor_type, actor_id, actor_identifier, ip_address, user_agent, ip_address_hash, user_agent_hash, context_json, created_at)
             VALUES (:action, :event, :actor_type, :actor_id, :actor_identifier, :ip_address, :user_agent, :ip_hash, :ua_hash, :context_json, UTC_TIMESTAMP())'
        );
        $safeEvent = substr($event, 0, 120);
        $stmt->execute([
            ':action' => $safeEvent,
            ':event' => $safeEvent,
            ':actor_type' => $actorType !== null ? substr($actorType, 0, 40) : null,
            ':actor_id' => $actorId,
            ':actor_identifier' => $actorIdentifier !== null ? substr($actorIdentifier, 0, 190) : null,
            ':ip_address' => null,
            ':user_agent' => null,
            ':ip_hash' => hash_value(client_ip_address()),
            ':ua_hash' => hash_value(user_agent_string()),
            ':context_json' => json_encode(audit_sanitize_context($context), JSON_THROW_ON_ERROR),
        ]);
    } catch (Throwable $exception) {
        error_log('Audit log failed: ' . $exception->getMessage());
    }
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
