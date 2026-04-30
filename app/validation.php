<?php
declare(strict_types=1);

function validate_required(string $value, string $label): array
{
    return trim($value) === '' ? [$label . ' is required.'] : [];
}

function validate_string_length(string $value, string $label, int $min, int $max): array
{
    $length = validation_strlen(trim($value));
    $errors = [];

    if ($min > 0 && $length < $min) {
        $errors[] = $label . ' must be at least ' . $min . ' characters.';
    }

    if ($length > $max) {
        $errors[] = $label . ' must be no more than ' . $max . ' characters.';
    }

    return $errors;
}

function validate_email_address(string $value, string $label): array
{
    $value = trim($value);
    if ($value === '') {
        return [$label . ' is required.'];
    }

    if (validation_strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return [$label . ' must be a valid email address.'];
    }

    return [];
}

function validate_url_value(string $value, string $label, bool $required = false): array
{
    $value = trim($value);
    if ($value === '') {
        return $required ? [$label . ' is required.'] : [];
    }

    return filter_var($value, FILTER_VALIDATE_URL) === false ? [$label . ' must be a valid URL.'] : [];
}

function validation_strlen(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}
