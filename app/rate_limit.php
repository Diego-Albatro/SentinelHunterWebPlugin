<?php
declare(strict_types=1);

function rate_limit_attempt(string $action, string $identifier, int $maxAttempts, int $windowSeconds): bool
{
    $maxAttempts = max(1, $maxAttempts);
    $windowSeconds = max(60, $windowSeconds);
    $rateKey = rate_limit_key($action, $identifier);
    $since = gmdate('Y-m-d H:i:s', time() - $windowSeconds);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + $windowSeconds);

    try {
        $pdo = db();
        $pdo->prepare('DELETE FROM rate_limits WHERE expires_at IS NOT NULL AND expires_at < UTC_TIMESTAMP()')->execute();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) AS attempts FROM rate_limits WHERE rate_key = :rate_key AND action = :action AND attempted_at >= :since'
        );
        $countStmt->execute([
            ':rate_key' => $rateKey,
            ':action' => $action,
            ':since' => $since,
        ]);
        $attempts = (int)($countStmt->fetch()['attempts'] ?? 0);

        rate_limit_record_database_attempt($pdo, $rateKey, $action, $identifier, $expiresAt);

        return $attempts < $maxAttempts;
    } catch (Throwable $exception) {
        error_log('Rate-limit database fallback used: ' . $exception->getMessage());

        return rate_limit_session_attempt($rateKey, $maxAttempts, $windowSeconds);
    }
}

function rate_limit_key(string $action, string $identifier): string
{
    return hash('sha256', $action . '|' . $identifier);
}

function rate_limit_record_database_attempt(PDO $pdo, string $rateKey, string $action, string $identifier, string $expiresAt): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO rate_limits (rate_key, action, identifier_hash, ip_address_hash, user_agent_hash, attempted_at, expires_at)
         VALUES (:rate_key, :action, :identifier_hash, :ip_hash, :ua_hash, UTC_TIMESTAMP(), :expires_at)'
    );

    $stmt->execute([
        ':rate_key' => $rateKey,
        ':action' => $action,
        ':identifier_hash' => hash_value($identifier),
        ':ip_hash' => hash_value(client_ip_address()),
        ':ua_hash' => hash_value(user_agent_string()),
        ':expires_at' => $expiresAt,
    ]);
}

function rate_limit_session_attempt(string $rateKey, int $maxAttempts, int $windowSeconds): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return true;
    }

    $now = time();
    $windowStart = $now - $windowSeconds;
    $attempts = $_SESSION['_rate_limits'][$rateKey] ?? [];
    if (!is_array($attempts)) {
        $attempts = [];
    }

    $attempts = array_values(array_filter(
        $attempts,
        static fn (int $timestamp): bool => $timestamp >= $windowStart
    ));

    $allowed = count($attempts) < $maxAttempts;
    $attempts[] = $now;
    $_SESSION['_rate_limits'][$rateKey] = $attempts;

    return $allowed;
}
