<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_schema.php';

function builder_pro_validate_page_json(mixed $data): array
{
    $errors = [];
    if (is_string($data)) {
        try {
            $data = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return ['Builder JSON is not valid JSON.'];
        }
    }

    if (!is_array($data)) {
        return ['Builder JSON root must be an object.'];
    }

    $version = $data['schema_version'] ?? null;
    if (!is_string($version) || trim($version) === '') {
        $errors[] = 'schema_version is required.';
    }

    $page = $data['page'] ?? null;
    if (!is_array($page)) {
        $errors[] = 'page object is required.';
    } else {
        $slug = (string)($page['slug'] ?? '');
        if (!preg_match('/^[a-z0-9_-]{1,100}$/', $slug)) {
            $errors[] = 'page.slug must be a safe slug.';
        }
        if (builder_pro_string_has_unsafe_code((string)($page['title'] ?? ''))) {
            $errors[] = 'page.title contains unsafe content.';
        }
        if (!in_array((string)($page['status'] ?? ''), ['draft', 'published', 'archived'], true)) {
            $errors[] = 'page.status must be draft, published, or archived.';
        }
    }

    $globals = $data['globals'] ?? [];
    if (!is_array($globals)) {
        $errors[] = 'globals must be an object.';
    } else {
        foreach (['header_id', 'footer_id'] as $key) {
            $value = $globals[$key] ?? null;
            if ($value !== null && (!is_string($value) || !preg_match('/^[a-zA-Z0-9_-]{1,190}$/', $value))) {
                $errors[] = "globals.{$key} must be a safe id or null.";
            }
        }
        if (isset($globals['theme_tokens']) && !is_array($globals['theme_tokens'])) {
            $errors[] = 'globals.theme_tokens must be an object.';
        }
    }

    $errors = builder_pro_collect_errors($errors, builder_pro_validate_breakpoints($data['breakpoints'] ?? null));

    if (!isset($data['tree'])) {
        $errors[] = 'tree root element is required.';
    } else {
        $treeErrors = builder_pro_validate_element($data['tree'], 'tree', 0);
        $errors = builder_pro_collect_errors($errors, $treeErrors);
        if (is_array($data['tree'] ?? null) && ($data['tree']['type'] ?? null) !== 'page') {
            $errors[] = 'tree root element must be type page.';
        }
    }

    return $errors;
}

function builder_pro_validate_element(mixed $element, string $path = 'element', int $depth = 0): array
{
    $errors = [];
    if ($depth > 24) {
        return ["{$path} exceeds maximum nesting depth."];
    }

    if (!is_array($element)) {
        return ["{$path} must be an object."];
    }

    $id = $element['id'] ?? null;
    if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,120}$/', $id)) {
        $errors[] = "{$path}.id must be a safe element id.";
    }

    $type = $element['type'] ?? null;
    if (!is_string($type) || !in_array($type, builder_pro_allowed_element_types(), true)) {
        $errors[] = "{$path}.type is not an approved element type.";
    }

    $name = $element['name'] ?? '';
    if (!is_string($name) || builder_pro_string_has_unsafe_code($name)) {
        $errors[] = "{$path}.name contains unsafe content.";
    }

    $settings = $element['settings'] ?? [];
    if (!is_array($settings)) {
        $errors[] = "{$path}.settings must be an object.";
    } else {
        $errors = builder_pro_collect_errors($errors, builder_pro_validate_settings($settings, "{$path}.settings"));
    }

    $children = $element['children'] ?? [];
    if (!is_array($children)) {
        $errors[] = "{$path}.children must be an array.";
    } else {
        $isList = array_keys($children) === range(0, count($children) - 1);
        if (!$isList && $children !== []) {
            $errors[] = "{$path}.children must be a list.";
        }

        if ($children !== [] && is_string($type) && !in_array($type, builder_pro_container_element_types(), true)) {
            $errors[] = "{$path}.children are not allowed for {$type} elements.";
        }

        foreach ($children as $index => $child) {
            if (is_array($child) && is_string($type) && is_string($child['type'] ?? null) && !builder_pro_can_contain_child($type, (string)$child['type'])) {
                $errors[] = "{$path}.children.{$index} cannot place {$child['type']} inside {$type}.";
            }
            $errors = builder_pro_collect_errors($errors, builder_pro_validate_element($child, "{$path}.children.{$index}", $depth + 1));
        }
    }

    foreach (array_keys($element) as $key) {
        if (!in_array($key, ['id', 'type', 'name', 'children', 'settings'], true)) {
            $errors[] = "{$path}.{$key} is not an approved element field.";
        }
    }

    return $errors;
}

function builder_pro_validate_settings(mixed $settings, string $path = 'settings'): array
{
    if (!is_array($settings)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    $allowed = ['content', 'style', 'advanced', 'responsive'];
    foreach (array_keys($settings) as $key) {
        if (!in_array($key, $allowed, true)) {
            $errors[] = "{$path}.{$key} is not an approved settings group.";
        }
    }

    $errors = builder_pro_collect_errors(
        $errors,
        builder_pro_validate_content_settings($settings['content'] ?? [], "{$path}.content"),
        builder_pro_validate_style_settings($settings['style'] ?? [], "{$path}.style"),
        builder_pro_validate_advanced_settings($settings['advanced'] ?? [], "{$path}.advanced"),
        builder_pro_validate_responsive_settings($settings['responsive'] ?? [], "{$path}.responsive")
    );

    return $errors;
}

function builder_pro_validate_style_value(string $property, mixed $value): array
{
    $allowed = builder_pro_allowed_style_properties();
    if (!array_key_exists($property, $allowed)) {
        return ["style.{$property} is not an approved style property."];
    }

    $rule = $allowed[$property];
    if (is_array($rule)) {
        return is_string($value) && in_array($value, $rule, true) ? [] : ["style.{$property} has an invalid value."];
    }

    return match ($rule) {
        'length' => builder_pro_is_safe_length($value) ? [] : ["style.{$property} must be a safe length."],
        'length-or-auto' => builder_pro_is_safe_length_or_auto($value) ? [] : ["style.{$property} must be a safe length or auto."],
        'media-path' => is_string($value) && builder_pro_validate_media_path($value) ? [] : ["style.{$property} must be a safe relative media path."],
        'background-size' => builder_pro_is_safe_background_size($value) ? [] : ["style.{$property} must be cover, contain, auto, or a safe length value."],
        'background-position' => builder_pro_is_safe_background_position($value) ? [] : ["style.{$property} must be a safe background position."],
        'aspect-ratio' => builder_pro_is_safe_aspect_ratio($value) ? [] : ["style.{$property} must be a safe aspect ratio."],
        'grid-template' => builder_pro_is_safe_grid_template($value) ? [] : ["style.{$property} must be a safe grid template."],
        'color' => builder_pro_is_safe_color($value) ? [] : ["style.{$property} must be a safe hex color."],
        'typography' => builder_pro_validate_typography($value, "style.{$property}"),
        'border' => builder_pro_validate_border($value, "style.{$property}"),
        'shadow' => builder_pro_validate_shadow($value, "style.{$property}"),
        default => ["style.{$property} has no validator."],
    };
}

function builder_pro_validate_url(string $url): bool
{
    $url = trim($url);
    if ($url === '' || builder_pro_string_has_unsafe_code($url)) {
        return false;
    }

    if (preg_match('/^\s*javascript:/i', $url) || preg_match('/^\s*data:/i', $url)) {
        return false;
    }

    if (str_starts_with($url, '/')) {
        return !str_starts_with($url, '//') && !str_contains($url, '\\');
    }

    if (str_starts_with($url, '#')) {
        return $url === '#' || (bool)preg_match('/^#[a-zA-Z0-9_-]{1,120}$/', $url);
    }

    return (bool)filter_var($url, FILTER_VALIDATE_URL)
        && (str_starts_with(strtolower($url), 'https://') || str_starts_with(strtolower($url), 'http://'));
}

function builder_pro_sanitize_text(mixed $value): string
{
    return trim(strip_tags((string)$value));
}

function builder_pro_validate_dynamic_tag(string $tag): bool
{
    $tag = trim($tag);
    if (str_starts_with($tag, '{{') && str_ends_with($tag, '}}')) {
        $tag = trim(substr($tag, 2, -2));
    }

    return in_array($tag, builder_pro_allowed_dynamic_tags(), true);
}

function builder_pro_collect_errors(array ...$errorGroups): array
{
    $errors = [];
    foreach ($errorGroups as $group) {
        foreach ($group as $error) {
            if (is_string($error) && $error !== '') {
                $errors[] = $error;
            }
        }
    }

    return $errors;
}

function builder_pro_validate_breakpoints(mixed $breakpoints): array
{
    if (!is_array($breakpoints)) {
        return ['breakpoints must be an object.'];
    }

    $errors = [];
    $allowed = array_keys(builder_pro_breakpoints());
    foreach (array_keys($breakpoints) as $key) {
        if (!in_array($key, $allowed, true)) {
            $errors[] = "breakpoints.{$key} is not approved.";
        }
    }

    foreach ($allowed as $key) {
        if (!isset($breakpoints[$key]) || !is_array($breakpoints[$key])) {
            $errors[] = "breakpoints.{$key} must be present.";
        }
    }

    return $errors;
}

function builder_pro_validate_content_settings(mixed $content, string $path): array
{
    if (!is_array($content)) {
        return ["{$path} must be an object."];
    }

    return builder_pro_validate_content_value($content, $path);
}

function builder_pro_validate_content_value(mixed $value, string $path): array
{
    $errors = [];
    if (is_array($value)) {
        foreach ($value as $key => $child) {
            $childPath = $path . '.' . (is_int($key) ? (string)$key : (string)$key);
            if (is_string($key) && ($key === 'dynamic_tag' || str_ends_with($key, '_dynamic_tag'))) {
                if (!is_string($child) || !builder_pro_validate_dynamic_tag($child)) {
                    $errors[] = "{$childPath} is not an approved dynamic tag.";
                }
            } elseif (is_string($key) && ($key === 'url' || str_ends_with($key, '_url'))) {
                if (!is_string($child) || !builder_pro_validate_url($child)) {
                    $errors[] = "{$childPath} must be a safe URL.";
                }
            } elseif (is_string($key) && ($key === 'image_path' || str_ends_with($key, '_path'))) {
                if (!is_string($child) || ($child !== '' && !builder_pro_validate_media_path($child))) {
                    $errors[] = "{$childPath} must be a safe relative media path.";
                }
            }
            $errors = builder_pro_collect_errors($errors, builder_pro_validate_content_value($child, $childPath));
        }
        return $errors;
    }

    if (is_string($value)) {
        if (builder_pro_string_has_unsafe_code($value)) {
            $errors[] = "{$path} contains unsafe content.";
        }
        foreach (builder_pro_extract_dynamic_tags($value) as $tag) {
            if (!builder_pro_validate_dynamic_tag($tag)) {
                $errors[] = "{$path} contains an unapproved dynamic tag.";
            }
        }
    }

    return $errors;
}

function builder_pro_validate_style_settings(mixed $style, string $path): array
{
    if (!is_array($style)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    foreach ($style as $property => $value) {
        if (!is_string($property)) {
            $errors[] = "{$path} contains an invalid style property.";
            continue;
        }
        foreach (builder_pro_validate_style_value($property, $value) as $error) {
            $errors[] = str_replace('style.', "{$path}.", $error);
        }
    }

    return $errors;
}

function builder_pro_validate_advanced_settings(mixed $advanced, string $path): array
{
    if (!is_array($advanced)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    $allowed = [
        'margin',
        'padding',
        'z_index',
        'custom_classes',
        'visibility',
        'anchor_id',
        'source_section_type',
        'source_section_key',
        'source_page_slug',
        'source_section_id',
    ];
    foreach ($advanced as $key => $value) {
        if (!is_string($key) || !in_array($key, $allowed, true)) {
            $errors[] = "{$path}.{$key} is not an approved advanced property.";
            continue;
        }

        if (in_array($key, ['margin', 'padding'], true)) {
            $errors = builder_pro_collect_errors($errors, builder_pro_validate_box_sides($value, "{$path}.{$key}", $key === 'margin'));
        } elseif ($key === 'z_index' && !is_int($value) && !(is_string($value) && preg_match('/^-?\d{1,5}$/', $value))) {
            $errors[] = "{$path}.z_index must be an integer.";
        } elseif ($key === 'custom_classes') {
            $errors = builder_pro_collect_errors($errors, builder_pro_validate_custom_classes($value, "{$path}.custom_classes"));
        } elseif ($key === 'visibility') {
            $errors = builder_pro_collect_errors($errors, builder_pro_validate_visibility($value, "{$path}.visibility"));
        } elseif ($key === 'anchor_id' && (!is_string($value) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,119}$/', $value))) {
            $errors[] = "{$path}.anchor_id must be a safe HTML id.";
        } elseif (in_array($key, ['source_section_type', 'source_section_key', 'source_page_slug'], true) && (!is_string($value) || !preg_match('/^[a-z0-9_-]{0,120}$/', $value))) {
            $errors[] = "{$path}.{$key} must be safe source metadata.";
        } elseif ($key === 'source_section_id' && !(is_int($value) || (is_string($value) && preg_match('/^\d{0,20}$/', $value)))) {
            $errors[] = "{$path}.source_section_id must be safe source metadata.";
        }
    }

    return $errors;
}

function builder_pro_validate_responsive_settings(mixed $responsive, string $path): array
{
    if (!is_array($responsive)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    $breakpoints = array_keys(builder_pro_breakpoints());
    foreach ($responsive as $breakpoint => $settings) {
        if (!is_string($breakpoint) || !in_array($breakpoint, $breakpoints, true)) {
            $errors[] = "{$path}.{$breakpoint} is not an approved breakpoint.";
            continue;
        }
        if (!is_array($settings)) {
            $errors[] = "{$path}.{$breakpoint} must be an object.";
            continue;
        }
        foreach (array_keys($settings) as $key) {
            if (!in_array($key, ['content', 'style', 'advanced'], true)) {
                $errors[] = "{$path}.{$breakpoint}.{$key} is not allowed in responsive overrides.";
            }
        }
        $errors = builder_pro_collect_errors(
            $errors,
            builder_pro_validate_content_settings($settings['content'] ?? [], "{$path}.{$breakpoint}.content"),
            builder_pro_validate_style_settings($settings['style'] ?? [], "{$path}.{$breakpoint}.style"),
            builder_pro_validate_advanced_settings($settings['advanced'] ?? [], "{$path}.{$breakpoint}.advanced")
        );
    }

    return $errors;
}

function builder_pro_string_has_unsafe_code(string $value): bool
{
    return preg_match('/<\s*script\b/i', $value) === 1
        || preg_match('/<\?(?:php|=)?/i', $value) === 1
        || preg_match('/\bon[a-z]+\s*=/i', $value) === 1
        || preg_match('/javascript\s*:/i', $value) === 1;
}

function builder_pro_extract_dynamic_tags(string $value): array
{
    preg_match_all('/\{\{\s*([a-z0-9_.-]+)\s*\}\}/i', $value, $matches);

    return $matches[1] ?? [];
}

function builder_pro_validate_media_path(string $path): bool
{
    $path = trim($path);
    if ($path === '' || builder_pro_string_has_unsafe_code($path) || str_contains($path, '\\') || str_contains($path, '..')) {
        return false;
    }

    if (preg_match('/^(?:https?:)?\/\//i', $path)) {
        return false;
    }

    return (bool)preg_match('/^\/[a-zA-Z0-9_\/.-]+\.(?:jpg|jpeg|png|webp|gif)$/', $path);
}

function builder_pro_is_safe_color(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $value = trim($value);

    return (bool)preg_match('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $value);
}

function builder_pro_is_safe_length(mixed $value): bool
{
    if (is_int($value) || is_float($value)) {
        return $value >= -9999 && $value <= 9999;
    }

    if (!is_string($value)) {
        return false;
    }

    $value = trim($value);

    return $value === '0' || (bool)preg_match('/^-?\d{1,4}(?:\.\d{1,3})?(?:px|rem|em|%|vh|vw)$/', $value);
}

function builder_pro_is_safe_length_or_auto(mixed $value): bool
{
    return $value === 'auto' || builder_pro_is_safe_length($value);
}

function builder_pro_is_safe_background_size(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }
    $value = trim($value);
    if (in_array($value, ['auto', 'cover', 'contain'], true)) {
        return true;
    }
    $parts = preg_split('/\s+/', $value) ?: [];
    if (count($parts) < 1 || count($parts) > 2) {
        return false;
    }

    foreach ($parts as $part) {
        if (!builder_pro_is_safe_length_or_auto($part)) {
            return false;
        }
    }

    return true;
}

function builder_pro_is_safe_background_position(mixed $value): bool
{
    if (!is_string($value) || builder_pro_string_has_unsafe_code($value)) {
        return false;
    }
    $value = trim($value);
    if ($value === '') {
        return false;
    }
    $allowedWords = ['left', 'right', 'top', 'bottom', 'center'];
    $parts = preg_split('/\s+/', $value) ?: [];
    if (count($parts) > 4) {
        return false;
    }
    foreach ($parts as $part) {
        if (in_array($part, $allowedWords, true) || builder_pro_is_safe_length($part)) {
            continue;
        }
        return false;
    }

    return true;
}

function builder_pro_is_safe_aspect_ratio(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }
    $value = trim($value);

    return (bool)preg_match('/^\d{1,3}(?:\.\d{1,3})?\s*\/\s*\d{1,3}(?:\.\d{1,3})?$/', $value);
}

function builder_pro_is_safe_grid_template(mixed $value): bool
{
    if (!is_string($value) || builder_pro_string_has_unsafe_code($value)) {
        return false;
    }

    $value = trim($value);
    if ($value === '' || preg_match('/(?:url|expression|;|<|>)/i', $value)) {
        return false;
    }

    return (bool)preg_match('/^[a-zA-Z0-9_,().\s%-]+$/', $value);
}

function builder_pro_validate_typography(mixed $value, string $path): array
{
    if (!is_array($value)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    $allowed = ['family', 'size', 'weight', 'line_height', 'letter_spacing'];
    foreach ($value as $key => $item) {
        if (!is_string($key) || !in_array($key, $allowed, true)) {
            $errors[] = "{$path}.{$key} is not an approved typography property.";
        } elseif (in_array($key, ['size', 'letter_spacing'], true) && !builder_pro_is_safe_length($item)) {
            $errors[] = "{$path}.{$key} must be a safe length.";
        } elseif ($key === 'line_height' && !builder_pro_is_safe_line_height($item)) {
            $errors[] = "{$path}.line_height must be a safe line-height.";
        } elseif ($key === 'weight' && !(is_string($item) && preg_match('/^(?:[3-9]00|normal|bold)$/', $item))) {
            $errors[] = "{$path}.weight is invalid.";
        } elseif ($key === 'family' && !(is_string($item) && preg_match('/^[a-zA-Z0-9 ,"_-]{1,120}$/', $item))) {
            $errors[] = "{$path}.family is invalid.";
        }
    }

    return $errors;
}

function builder_pro_validate_border(mixed $value, string $path): array
{
    if ($value === 'none') {
        return [];
    }
    if (!is_array($value)) {
        return ["{$path} must be an object or none."];
    }

    $errors = [];
    foreach ($value as $key => $item) {
        if ($key === 'width' && !builder_pro_is_safe_length($item)) {
            $errors[] = "{$path}.width must be a safe length.";
        } elseif ($key === 'style' && !(is_string($item) && in_array($item, ['solid', 'dashed', 'dotted', 'none'], true))) {
            $errors[] = "{$path}.style is invalid.";
        } elseif ($key === 'color' && !builder_pro_is_safe_color($item)) {
            $errors[] = "{$path}.color must be a safe color.";
        } elseif (!in_array($key, ['width', 'style', 'color'], true)) {
            $errors[] = "{$path}.{$key} is not an approved border property.";
        }
    }

    return $errors;
}

function builder_pro_validate_shadow(mixed $value, string $path): array
{
    if ($value === 'none') {
        return [];
    }
    if (!is_array($value)) {
        return ["{$path} must be an object or none."];
    }

    $errors = [];
    foreach ($value as $key => $item) {
        if ($key === 'preset' && !(is_string($item) && in_array($item, ['none', 'soft', 'medium', 'glow', 'red_glow', 'deep'], true))) {
            $errors[] = "{$path}.preset is invalid.";
        } elseif (in_array($key, ['x', 'y', 'blur', 'spread'], true) && !builder_pro_is_safe_length($item)) {
            $errors[] = "{$path}.{$key} must be a safe length.";
        } elseif ($key === 'color' && !builder_pro_is_safe_color($item)) {
            $errors[] = "{$path}.color must be a safe color.";
        } elseif (!in_array($key, ['preset', 'x', 'y', 'blur', 'spread', 'color'], true)) {
            $errors[] = "{$path}.{$key} is not an approved shadow property.";
        }
    }

    return $errors;
}

function builder_pro_is_safe_line_height(mixed $value): bool
{
    if (is_int($value) || is_float($value)) {
        return $value >= 1 && $value <= 2.5;
    }
    if (!is_string($value)) {
        return false;
    }
    $value = trim($value);
    if (preg_match('/^\d(?:\.\d{1,2})?$/', $value)) {
        $number = (float)$value;
        return $number >= 1 && $number <= 2.5;
    }

    return builder_pro_is_safe_length($value);
}

function builder_pro_validate_box_sides(mixed $value, string $path, bool $allowAuto = false): array
{
    $lengthValidator = static fn (mixed $item): bool => $allowAuto ? builder_pro_is_safe_length_or_auto($item) : builder_pro_is_safe_length($item);
    if ($lengthValidator($value)) {
        return [];
    }
    if (!is_array($value)) {
        return ["{$path} must be a safe length or box object."];
    }

    $errors = [];
    foreach ($value as $key => $item) {
        if (!in_array($key, ['top', 'right', 'bottom', 'left'], true)) {
            $errors[] = "{$path}.{$key} is not a box side.";
        } elseif (!$lengthValidator($item)) {
            $errors[] = "{$path}.{$key} must be a safe length.";
        }
    }

    return $errors;
}

function builder_pro_validate_custom_classes(mixed $value, string $path): array
{
    $classes = is_array($value) ? $value : (is_string($value) ? preg_split('/\s+/', trim($value)) : null);
    if (!is_array($classes)) {
        return ["{$path} must be a string or list."];
    }

    $errors = [];
    foreach ($classes as $class) {
        if (!is_string($class) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,80}$/', $class)) {
            $errors[] = "{$path} contains an unsafe class name.";
        }
    }

    return $errors;
}

function builder_pro_validate_visibility(mixed $value, string $path): array
{
    if (!is_array($value)) {
        return ["{$path} must be an object."];
    }

    $errors = [];
    foreach ($value as $breakpoint => $visible) {
        if (!in_array($breakpoint, array_keys(builder_pro_breakpoints()), true)) {
            $errors[] = "{$path}.{$breakpoint} is not an approved breakpoint.";
        } elseif (!is_bool($visible)) {
            $errors[] = "{$path}.{$breakpoint} must be boolean.";
        }
    }

    return $errors;
}
