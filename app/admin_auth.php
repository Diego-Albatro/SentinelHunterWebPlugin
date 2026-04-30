<?php
declare(strict_types=1);

function current_admin(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }

    $adminId = $_SESSION['admin_id'] ?? null;
    $email = $_SESSION['admin_email'] ?? null;
    $name = $_SESSION['admin_name'] ?? null;
    $role = $_SESSION['admin_role'] ?? null;

    if (!is_int($adminId) && !ctype_digit((string)$adminId)) {
        return null;
    }

    if (!is_string($email) || $email === '' || !is_string($name) || $name === '' || !is_string($role) || $role === '') {
        return null;
    }

    return [
        'id' => (int)$adminId,
        'email' => $email,
        'full_name' => $name,
        'role' => $role,
    ];
}

function admin_is_logged_in(): bool
{
    return current_admin() !== null;
}

function require_admin_login(): void
{
    if (admin_is_logged_in()) {
        return;
    }

    redirect_to('/admin/login.php?next=' . rawurlencode((string)($_SERVER['REQUEST_URI'] ?? '/admin/index.php')));
}

function admin_session_regenerate(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session is required for admin authentication.');
    }

    session_regenerate_id(true);
    $_SESSION['_regenerated_at'] = time();
}

function login_admin(array $admin): void
{
    admin_session_regenerate();
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_email'] = (string)$admin['email'];
    $_SESSION['admin_name'] = (string)$admin['full_name'];
    $_SESSION['admin_role'] = (string)$admin['role'];
}

function logout_admin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['admin_name'], $_SESSION['admin_role']);
    admin_session_regenerate();
}

function find_admin_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => strtolower(trim($email))]);
    $admin = $stmt->fetch();

    return is_array($admin) ? $admin : null;
}

function verify_admin_login(string $email, string $password): ?array
{
    $admin = find_admin_by_email($email);

    if ($admin === null || (string)$admin['status'] !== 'active') {
        return null;
    }

    if (!password_verify($password, (string)$admin['password_hash'])) {
        return null;
    }

    return $admin;
}

function update_admin_last_login(int $adminId): void
{
    $stmt = db()->prepare('UPDATE admins SET last_login_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':id' => $adminId]);
}

function admin_rate_identifier(string $email = ''): string
{
    return client_ip_address() . '|admin|' . strtolower(trim($email));
}

function admin_safe_next_path(string $next): string
{
    $next = trim($next);
    if ($next === '' || !str_starts_with($next, '/admin/') || str_starts_with($next, '//')) {
        return '/admin/index.php';
    }

    if (str_contains($next, "\r") || str_contains($next, "\n")) {
        return '/admin/index.php';
    }

    return $next;
}
