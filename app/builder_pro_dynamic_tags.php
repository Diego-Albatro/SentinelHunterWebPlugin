<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_schema.php';

function builder_pro_resolve_dynamic_tags(string $value, array $context = []): string
{
    return (string)preg_replace_callback(
        '/\{\{\s*([a-z0-9_.-]+)\s*\}\}/i',
        static function (array $matches) use ($context): string {
            return builder_pro_resolve_dynamic_tag((string)($matches[1] ?? ''), $context);
        },
        $value
    );
}

function builder_pro_resolve_dynamic_tag(string $tag, array $context = []): string
{
    $tag = trim($tag);
    if (str_starts_with($tag, '{{') && str_ends_with($tag, '}}')) {
        $tag = trim(substr($tag, 2, -2));
    }

    if (!in_array($tag, builder_pro_allowed_dynamic_tags(), true)) {
        return '';
    }

    return match ($tag) {
        'site.name' => builder_pro_context_string($context, ['site', 'name']),
        'site.tagline' => builder_pro_context_string($context, ['site', 'tagline']),
        'page.title' => builder_pro_context_string($context, ['page', 'title']),
        'page.slug' => builder_pro_context_string($context, ['page', 'slug']),
        'user.email' => builder_pro_context_string($context, ['user', 'email']),
        'license.plan' => builder_pro_context_string($context, ['license', 'plan']),
        'date.year' => gmdate('Y'),
        'date.today' => gmdate('Y-m-d'),
        default => '',
    };
}

function builder_pro_context_string(array $context, array $path): string
{
    $value = $context;
    foreach ($path as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return '';
        }
        $value = $value[$segment];
    }

    if (is_scalar($value)) {
        return (string)$value;
    }

    return '';
}
