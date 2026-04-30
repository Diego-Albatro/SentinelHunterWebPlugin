<?php
declare(strict_types=1);

function generate_license_key(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $bytes = random_bytes(25);
    $characters = '';

    for ($i = 0; $i < strlen($bytes); $i++) {
        $characters .= $alphabet[ord($bytes[$i]) % 32];
    }

    return 'SH-' . implode('-', str_split($characters, 5));
}

function license_key_prefix(string $licenseKey): string
{
    return substr(normalize_license_key($licenseKey), 0, 12);
}

function hash_license_key(string $licenseKey): string
{
    return hash_hmac('sha256', normalize_license_key($licenseKey), license_hash_secret());
}

function mask_license_key_prefix(?string $prefix): string
{
    $prefix = trim((string)$prefix);
    if ($prefix === '') {
        return 'SH-unknown';
    }

    return $prefix . '...';
}

function normalize_license_key(string $licenseKey): string
{
    return strtoupper(preg_replace('/\s+/', '', trim($licenseKey)) ?? '');
}

function license_hash_secret(): string
{
    $config = sh_config();
    $secret = trim((string)($config['license_hash_secret'] ?? ''));

    if ($secret !== '') {
        return $secret;
    }

    if (($config['app_env'] ?? 'local') === 'production') {
        throw new RuntimeException('LICENSE_HASH_SECRET is required in production.');
    }

    return hash('sha256', BASE_PATH . '|sentinelhunter-local-license-hash-secret');
}
