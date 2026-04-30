<?php
declare(strict_types=1);

function password_hash_secure(string $password): string
{
    $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_hash($password, $algorithm);

    if ($hash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    return $hash;
}

function current_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }

    $userId = $_SESSION['user_id'] ?? null;
    $email = $_SESSION['user_email'] ?? null;
    $name = $_SESSION['user_name'] ?? null;

    if (!is_int($userId) && !ctype_digit((string)$userId)) {
        return null;
    }

    if (!is_string($email) || $email === '' || !is_string($name) || $name === '') {
        return null;
    }

    return [
        'id' => (int)$userId,
        'email' => $email,
        'full_name' => $name,
    ];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    redirect_to('/login.php?next=' . rawurlencode((string)($_SERVER['REQUEST_URI'] ?? '/dashboard.php')));
}

function login_user(array $user): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session is required for login.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_email'] = (string)$user['email'];
    $_SESSION['user_name'] = (string)$user['full_name'];
    $_SESSION['_regenerated_at'] = time();
}

function logout_user(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
    session_regenerate_id(true);
    $_SESSION['_regenerated_at'] = time();
}

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => strtolower(trim($email))]);
    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function create_user(string $email, string $password, string $fullName, ?string $companyName = null): int
{
    $stmt = db()->prepare(
        'INSERT INTO users (email, password_hash, full_name, company_name, status, created_at, updated_at)
         VALUES (:email, :password_hash, :full_name, :company_name, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':email' => strtolower(trim($email)),
        ':password_hash' => password_hash_secure($password),
        ':full_name' => trim($fullName),
        ':company_name' => $companyName !== null && trim($companyName) !== '' ? trim($companyName) : null,
        ':status' => 'active',
    ]);

    return (int)db()->lastInsertId();
}

function verify_login(string $email, string $password): ?array
{
    $user = find_user_by_email($email);

    if ($user === null || (string)$user['status'] !== 'active') {
        return null;
    }

    if (!password_verify($password, (string)$user['password_hash'])) {
        return null;
    }

    return $user;
}

function update_user_last_login(int $userId): void
{
    $stmt = db()->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':id' => $userId]);
}

function auth_rate_identifier(string $email = ''): string
{
    return client_ip_address() . '|' . strtolower(trim($email));
}
