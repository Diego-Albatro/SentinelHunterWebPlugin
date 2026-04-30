<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the command line.\n";
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/config.php';
require_once BASE_PATH . '/app/helpers.php';
require_once BASE_PATH . '/app/db.php';
require_once BASE_PATH . '/app/audit.php';

$updatePassword = in_array('--update-password', $argv ?? [], true);

try {
    $email = seed_read_value('SEED_ADMIN_EMAIL', 'Admin email');
    $password = seed_read_secret('SEED_ADMIN_PASSWORD', 'Admin password');
    $fullName = seed_read_value('SEED_ADMIN_NAME', 'Admin full name');

    $email = strtolower(trim($email));
    $fullName = trim($fullName);

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        seed_fail('Invalid admin email.');
    }

    if (strlen($password) < 12) {
        seed_fail('Admin password must be at least 12 characters.');
    }

    if ($fullName === '' || strlen($fullName) > 160) {
        seed_fail('Admin full name is required and must be 160 characters or fewer.');
    }

    $pdo = db();
    $existingStmt = $pdo->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
    $existingStmt->execute([':email' => $email]);
    $existing = $existingStmt->fetch();
    $passwordHash = seed_password_hash($password);

    if ($existing === false) {
        $insertStmt = $pdo->prepare(
            'INSERT INTO admins (email, password_hash, full_name, role, status, created_at, updated_at)
             VALUES (:email, :password_hash, :full_name, :role, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $insertStmt->execute([
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':full_name' => $fullName,
            ':role' => 'owner',
            ':status' => 'active',
        ]);

        audit_log('admin.seed.created', ['email_hash' => hash_value($email)], 'system', null, (int)$pdo->lastInsertId());
        seed_success('Admin user created.');
    }

    $adminId = (int)$existing['id'];

    if (!$updatePassword) {
        audit_log('admin.seed.exists', ['email_hash' => hash_value($email)], 'system', null, $adminId);
        seed_success('Admin user already exists. Password was not changed. Use --update-password to rotate it.');
    }

    $updateStmt = $pdo->prepare(
        'UPDATE admins
         SET password_hash = :password_hash, full_name = :full_name, updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $updateStmt->execute([
        ':password_hash' => $passwordHash,
        ':full_name' => $fullName,
        ':id' => $adminId,
    ]);

    audit_log('admin.seed.password_updated', ['email_hash' => hash_value($email)], 'system', null, $adminId);
    seed_success('Admin user exists. Password was updated.');
} catch (Throwable $exception) {
    seed_fail('Admin seed failed. Check database configuration and schema import.');
}

function seed_read_value(string $envName, string $prompt): string
{
    $value = getenv($envName);
    if ($value !== false && trim((string)$value) !== '') {
        return trim((string)$value);
    }

    $input = seed_prompt($prompt . ': ');
    return trim((string)$input);
}

function seed_read_secret(string $envName, string $prompt): string
{
    $value = getenv($envName);
    if ($value !== false && (string)$value !== '') {
        return (string)$value;
    }

    $input = seed_prompt($prompt . ': ');
    return (string)$input;
}

function seed_prompt(string $prompt): string
{
    if (function_exists('readline')) {
        $value = readline($prompt);
        return (string)$value;
    }

    echo $prompt;
    $value = fgets(STDIN);

    return $value === false ? '' : $value;
}

function seed_password_hash(string $password): string
{
    $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_hash($password, $algorithm);

    if ($hash === false) {
        seed_fail('Could not hash admin password.');
    }

    return $hash;
}

function seed_success(string $message): void
{
    echo $message . "\n";
    exit(0);
}

function seed_fail(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}
