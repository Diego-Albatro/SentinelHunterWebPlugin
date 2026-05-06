<?php
declare(strict_types=1);

function theme_builder_group_labels(): array
{
    return [
        'brand' => 'Brand Settings',
        'colors' => 'Color Settings',
        'shape' => 'Button / Shape Settings',
        'layout' => 'Typography / Layout Settings',
        'footer' => 'Footer Settings',
        'cta' => 'Global CTA Settings',
    ];
}

function theme_builder_definitions(): array
{
    $content = theme_builder_fallback_content();
    $theme = theme_builder_fallback_theme();
    $site = $content['site'] ?? [];
    $colors = $theme['colors'] ?? [];

    return [
        'site_name' => ['group' => 'brand', 'label' => 'Site name', 'type' => 'text', 'default' => (string)($site['name'] ?? 'SentinelHunter'), 'max' => 80],
        'site_tagline' => ['group' => 'brand', 'label' => 'Site tagline', 'type' => 'textarea', 'default' => (string)($site['tagline'] ?? ''), 'max' => 240],
        'logo_text' => ['group' => 'brand', 'label' => 'Logo text', 'type' => 'text', 'default' => (string)($site['name'] ?? 'SentinelHunter'), 'max' => 80],
        'brand_mark_label' => ['group' => 'brand', 'label' => 'Brand mark label', 'type' => 'text', 'default' => 'SH', 'max' => 24],
        'primary_nav_cta_text' => ['group' => 'brand', 'label' => 'Primary nav CTA text', 'type' => 'text', 'default' => 'Get Started', 'max' => 80],
        'primary_nav_cta_url' => ['group' => 'brand', 'label' => 'Primary nav CTA URL', 'type' => 'url', 'default' => '/pilot-review.php', 'max' => 500],

        'primary_color' => ['group' => 'colors', 'label' => 'Primary color', 'type' => 'color', 'default' => (string)($colors['primary'] ?? '#ff2525')],
        'primary_color_dark' => ['group' => 'colors', 'label' => 'Primary dark color', 'type' => 'color', 'default' => '#8f0e0e'],
        'accent_color' => ['group' => 'colors', 'label' => 'Accent color', 'type' => 'color', 'default' => (string)($colors['accent'] ?? '#ff2525')],
        'background_color' => ['group' => 'colors', 'label' => 'Background color', 'type' => 'color', 'default' => (string)($colors['background'] ?? '#030303')],
        'surface_color' => ['group' => 'colors', 'label' => 'Surface color', 'type' => 'color', 'default' => '#101010'],
        'border_color' => ['group' => 'colors', 'label' => 'Border color', 'type' => 'color', 'default' => '#2a2a2a'],
        'text_color' => ['group' => 'colors', 'label' => 'Text color', 'type' => 'color', 'default' => (string)($colors['text'] ?? '#ffffff')],
        'muted_text_color' => ['group' => 'colors', 'label' => 'Muted text color', 'type' => 'color', 'default' => (string)($colors['muted_text'] ?? '#a8a8a8')],
        'danger_color' => ['group' => 'colors', 'label' => 'Danger color', 'type' => 'color', 'default' => '#ff4a4a'],
        'success_color' => ['group' => 'colors', 'label' => 'Success color', 'type' => 'color', 'default' => '#34d399'],

        'button_radius' => ['group' => 'shape', 'label' => 'Button radius', 'type' => 'choice', 'default' => '6px', 'choices' => theme_builder_radius_choices()],
        'card_radius' => ['group' => 'shape', 'label' => 'Card radius', 'type' => 'choice', 'default' => '8px', 'choices' => theme_builder_radius_choices()],
        'input_radius' => ['group' => 'shape', 'label' => 'Input radius', 'type' => 'choice', 'default' => '6px', 'choices' => theme_builder_radius_choices()],
        'glow_strength' => ['group' => 'shape', 'label' => 'Glow strength', 'type' => 'choice', 'default' => 'medium', 'choices' => ['none' => 'None', 'soft' => 'Soft', 'medium' => 'Medium', 'strong' => 'Strong']],
        'shadow_strength' => ['group' => 'shape', 'label' => 'Shadow strength', 'type' => 'choice', 'default' => 'strong', 'choices' => ['none' => 'None', 'soft' => 'Soft', 'medium' => 'Medium', 'strong' => 'Strong']],
        'border_opacity' => ['group' => 'shape', 'label' => 'Border opacity', 'type' => 'choice', 'default' => 'medium', 'choices' => ['soft' => 'Soft', 'medium' => 'Medium', 'strong' => 'Strong']],

        'base_font_family' => ['group' => 'layout', 'label' => 'Base font family', 'type' => 'choice', 'default' => 'system', 'choices' => ['system' => 'System Sans', 'technical' => 'Technical Sans', 'mono' => 'Monospace']],
        'heading_weight' => ['group' => 'layout', 'label' => 'Heading weight', 'type' => 'choice', 'default' => '900', 'choices' => ['700' => 'Bold', '800' => 'Extra Bold', '900' => 'Black']],
        'container_width' => ['group' => 'layout', 'label' => 'Container width', 'type' => 'choice', 'default' => '1180px', 'choices' => ['1080px' => 'Compact', '1180px' => 'Default', '1280px' => 'Wide']],
        'section_spacing' => ['group' => 'layout', 'label' => 'Section spacing', 'type' => 'choice', 'default' => 'normal', 'choices' => ['compact' => 'Compact', 'normal' => 'Normal', 'spacious' => 'Spacious']],

        'footer_tagline' => ['group' => 'footer', 'label' => 'Footer tagline', 'type' => 'textarea', 'default' => 'License-backed security scanner, authorized pilot security review, and client-ready vulnerability reporting.', 'max' => 240],
        'footer_cta_text' => ['group' => 'footer', 'label' => 'Footer CTA text', 'type' => 'text', 'default' => 'Request Review', 'max' => 80],
        'footer_cta_url' => ['group' => 'footer', 'label' => 'Footer CTA URL', 'type' => 'url', 'default' => '/pilot-review.php', 'max' => 500],
        'footer_disclaimer' => ['group' => 'footer', 'label' => 'Footer disclaimer', 'type' => 'textarea', 'default' => 'Authorized security review only.', 'max' => 240],
        'copyright_text' => ['group' => 'footer', 'label' => 'Copyright text', 'type' => 'text', 'default' => 'SentinelHunter. Authorized security review only.', 'max' => 140],

        'global_cta_title' => ['group' => 'cta', 'label' => 'Global CTA title', 'type' => 'text', 'default' => 'Ready to start?', 'max' => 120],
        'global_cta_body' => ['group' => 'cta', 'label' => 'Global CTA body', 'type' => 'textarea', 'default' => 'Request a scoped SentinelHunter pilot security review.', 'max' => 240],
        'global_cta_primary_text' => ['group' => 'cta', 'label' => 'Primary CTA text', 'type' => 'text', 'default' => 'Start Pilot Review', 'max' => 80],
        'global_cta_primary_url' => ['group' => 'cta', 'label' => 'Primary CTA URL', 'type' => 'url', 'default' => '/pilot-review.php', 'max' => 500],
        'global_cta_secondary_text' => ['group' => 'cta', 'label' => 'Secondary CTA text', 'type' => 'text', 'default' => 'Contact', 'max' => 80],
        'global_cta_secondary_url' => ['group' => 'cta', 'label' => 'Secondary CTA URL', 'type' => 'url', 'default' => '/contact.php', 'max' => 500],
    ];
}

function theme_builder_radius_choices(): array
{
    return ['0px' => '0px', '6px' => '6px', '10px' => '10px', '14px' => '14px', '18px' => '18px', '24px' => '24px', '999px' => '999px'];
}

function theme_builder_defaults(): array
{
    $defaults = [];
    foreach (theme_builder_definitions() as $key => $definition) {
        $defaults[$key] = (string)$definition['default'];
    }

    return $defaults;
}

function theme_builder_table_available(): bool
{
    if (defined('SITE_EDITOR_DISABLE_DB') && SITE_EDITOR_DISABLE_DB === true) {
        return false;
    }

    try {
        $stmt = db()->query(
            "SELECT table_name
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = 'site_theme_settings'
             LIMIT 1"
        );

        return (bool)$stmt->fetch();
    } catch (Throwable $exception) {
        error_log('Theme builder table check failed: ' . $exception->getMessage());
        return false;
    }
}

function theme_builder_settings(): array
{
    $settings = theme_builder_defaults();
    if (!theme_builder_table_available()) {
        return $settings;
    }

    try {
        $allowed = array_keys(theme_builder_definitions());
        if ($allowed === []) {
            return $settings;
        }

        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $stmt = db()->prepare("SELECT setting_key, setting_value FROM site_theme_settings WHERE setting_key IN ({$placeholders})");
        $stmt->execute($allowed);
        foreach ($stmt->fetchAll() as $row) {
            $key = (string)$row['setting_key'];
            $value = (string)($row['setting_value'] ?? '');
            [$errors, $clean] = theme_builder_validate_setting($key, $value);
            if ($errors === []) {
                $settings[$key] = $clean;
            }
        }
    } catch (Throwable $exception) {
        error_log('Theme builder settings load failed: ' . $exception->getMessage());
    }

    return $settings;
}

function theme_builder_setting(string $key, mixed $fallback = null): mixed
{
    $settings = theme_builder_settings();

    return $settings[$key] ?? $fallback;
}

function theme_builder_grouped_definitions(): array
{
    $groups = [];
    foreach (theme_builder_definitions() as $key => $definition) {
        $groups[(string)$definition['group']][$key] = $definition;
    }

    return $groups;
}

function theme_builder_validate_setting(string $key, mixed $value): array
{
    $definitions = theme_builder_definitions();
    if (!isset($definitions[$key])) {
        return [['Unknown theme setting.'], null];
    }

    $definition = $definitions[$key];
    $value = trim((string)$value);
    $errors = [];
    $clean = $value;

    if (($definition['type'] ?? '') === 'color') {
        $clean = theme_builder_validate_color($value);
        if ($clean === '') {
            $errors[] = $definition['label'] . ' must be a safe hex color.';
        }
    } elseif (($definition['type'] ?? '') === 'url') {
        $clean = theme_builder_validate_url($value);
        if ($value !== '' && $clean === '') {
            $errors[] = $definition['label'] . ' must be a safe relative, anchor, mailto, tel, or HTTP(S) URL.';
        }
    } elseif (($definition['type'] ?? '') === 'choice') {
        $choices = is_array($definition['choices'] ?? null) ? $definition['choices'] : [];
        if (!array_key_exists($value, $choices)) {
            $errors[] = $definition['label'] . ' must use an allowed value.';
        }
    } else {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        $max = (int)($definition['max'] ?? 160);
        if ($max > 0 && strlen($clean) > $max) {
            $errors[] = $definition['label'] . ' is too long.';
        }
    }

    return [$errors, $errors === [] ? $clean : null];
}

function theme_builder_validate_color(string $color): string
{
    $color = strtolower(trim($color));
    if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color, $matches)) {
        return '';
    }

    $hex = ltrim($color, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }

    return '#' . $hex;
}

function theme_builder_validate_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    if (str_contains($url, "\0") || str_contains($url, "\r") || str_contains($url, "\n")) {
        return '';
    }

    if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
        return substr($url, 0, 500);
    }

    if (filter_var($url, FILTER_VALIDATE_URL) && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
        return substr($url, 0, 500);
    }

    return '';
}

function theme_builder_save_settings(array $input, int $adminId, ?string $group = null): array
{
    if (!theme_builder_table_available()) {
        return ['Theme settings table is missing.'];
    }

    $definitions = theme_builder_definitions();
    $errors = [];
    $clean = [];

    foreach ($definitions as $key => $definition) {
        if ($group !== null && (string)$definition['group'] !== $group) {
            continue;
        }

        [$settingErrors, $value] = theme_builder_validate_setting($key, $input[$key] ?? $definition['default']);
        if ($settingErrors !== []) {
            $errors = array_merge($errors, $settingErrors);
            continue;
        }

        $clean[$key] = (string)$value;
    }

    if ($errors !== []) {
        return $errors;
    }

    theme_builder_revision_snapshot_group($group ?? 'all', $group === null ? theme_builder_settings() : cms_revision_theme_settings_for_group_safe($group), 'theme_save', 'Before theme settings save');

    theme_builder_upsert_settings($clean);
    audit_log('cms.theme_builder_updated', ['keys' => array_keys($clean), 'group' => $group ?? 'all'], 'admin', null, $adminId);

    return [];
}

function theme_builder_reset_group(string $group, int $adminId): array
{
    $group = preg_replace('/[^a-z_]/', '', strtolower($group)) ?? '';
    if (!isset(theme_builder_group_labels()[$group])) {
        return ['Unknown theme group.'];
    }

    $defaults = [];
    foreach (theme_builder_definitions() as $key => $definition) {
        if ((string)$definition['group'] === $group) {
            $defaults[$key] = (string)$definition['default'];
        }
    }

    theme_builder_revision_snapshot_group($group, cms_revision_theme_settings_for_group_safe($group), 'theme_reset', 'Before theme group reset');

    theme_builder_upsert_settings($defaults);
    audit_log('cms.theme_builder_reset_group', ['group' => $group, 'keys' => array_keys($defaults)], 'admin', null, $adminId);

    return [];
}

function theme_builder_upsert_settings(array $settings): void
{
    $stmt = db()->prepare(
        'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
         VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
    );

    foreach ($settings as $key => $value) {
        $stmt->execute([':setting_key' => $key, ':setting_value' => $value]);
    }
}

function theme_builder_css_variables(): array
{
    $settings = theme_builder_settings();
    $glow = theme_builder_glow_value((string)$settings['glow_strength'], (string)$settings['primary_color']);
    $shadow = theme_builder_shadow_value((string)$settings['shadow_strength']);
    $sectionSpacing = ['compact' => '3.5rem', 'normal' => '5rem', 'spacious' => '7rem'][(string)$settings['section_spacing']] ?? '5rem';
    $borderOpacity = ['soft' => '0.12', 'medium' => '0.2', 'strong' => '0.34'][(string)$settings['border_opacity']] ?? '0.2';

    return [
        '--cms-primary' => (string)$settings['primary_color'],
        '--cms-primary-dark' => (string)$settings['primary_color_dark'],
        '--cms-accent' => (string)$settings['accent_color'],
        '--cms-background' => (string)$settings['background_color'],
        '--cms-surface' => (string)$settings['surface_color'],
        '--cms-border' => (string)$settings['border_color'],
        '--cms-border-opacity' => $borderOpacity,
        '--cms-text' => (string)$settings['text_color'],
        '--cms-muted-text' => (string)$settings['muted_text_color'],
        '--cms-danger' => (string)$settings['danger_color'],
        '--cms-success' => (string)$settings['success_color'],
        '--cms-button-radius' => (string)$settings['button_radius'],
        '--cms-card-radius' => (string)$settings['card_radius'],
        '--cms-input-radius' => (string)$settings['input_radius'],
        '--cms-glow-shadow' => $glow,
        '--cms-panel-shadow' => $shadow,
        '--cms-base-font-family' => theme_builder_font_family((string)$settings['base_font_family']),
        '--cms-heading-weight' => (string)$settings['heading_weight'],
        '--cms-container-width' => (string)$settings['container_width'],
        '--cms-section-spacing' => $sectionSpacing,
    ];
}

function render_theme_builder_css(): string
{
    $variables = theme_builder_css_variables();
    $lines = [':root {'];
    foreach ($variables as $name => $value) {
        if (!preg_match('/^--cms-[a-z0-9-]+$/', $name)) {
            continue;
        }
        $lines[] = '  ' . $name . ': ' . $value . ';';
    }
    $lines[] = '}';

    return '<style id="cms-theme-vars">' . "\n" . e(implode("\n", $lines)) . "\n" . '</style>';
}

function theme_builder_public_theme(array $theme): array
{
    $settings = theme_builder_settings();
    $theme['colors']['primary'] = (string)$settings['primary_color'];
    $theme['colors']['secondary'] = (string)$settings['accent_color'];
    $theme['colors']['accent'] = (string)$settings['accent_color'];
    $theme['colors']['background'] = (string)$settings['background_color'];
    $theme['colors']['card_background'] = (string)$settings['surface_color'];
    $theme['colors']['text'] = (string)$settings['text_color'];
    $theme['colors']['muted_text'] = (string)$settings['muted_text_color'];
    $theme['colors']['border'] = (string)$settings['border_color'];

    return $theme;
}

function theme_builder_public_content(array $content): array
{
    $settings = theme_builder_settings();
    $content['site']['name'] = (string)$settings['site_name'];
    $content['site']['tagline'] = (string)$settings['site_tagline'];
    $content['site']['logo_text'] = (string)$settings['logo_text'];
    $content['site']['brand_mark_label'] = (string)$settings['brand_mark_label'];
    $content['site']['nav_cta_text'] = (string)$settings['primary_nav_cta_text'];
    $content['site']['nav_cta_url'] = (string)$settings['primary_nav_cta_url'];
    $content['footer']['tagline'] = (string)$settings['footer_tagline'];
    $content['footer']['cta_text'] = (string)$settings['footer_cta_text'];
    $content['footer']['cta_url'] = (string)$settings['footer_cta_url'];
    $content['footer']['disclaimer'] = (string)$settings['footer_disclaimer'];
    $content['footer']['copyright_text'] = (string)$settings['copyright_text'];
    $content['global_cta'] = [
        'title' => (string)$settings['global_cta_title'],
        'body' => (string)$settings['global_cta_body'],
        'primary_text' => (string)$settings['global_cta_primary_text'],
        'primary_url' => (string)$settings['global_cta_primary_url'],
        'secondary_text' => (string)$settings['global_cta_secondary_text'],
        'secondary_url' => (string)$settings['global_cta_secondary_url'],
    ];

    return $content;
}

function theme_builder_font_family(string $choice): string
{
    return match ($choice) {
        'technical' => 'Inter, ui-sans-serif, system-ui, sans-serif',
        'mono' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
        default => 'Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, system-ui, sans-serif',
    };
}

function theme_builder_glow_value(string $strength, string $color): string
{
    return match ($strength) {
        'none' => 'none',
        'soft' => '0 0 18px ' . theme_builder_hex_to_rgba($color, 0.18),
        'strong' => '0 0 46px ' . theme_builder_hex_to_rgba($color, 0.42),
        default => '0 0 34px ' . theme_builder_hex_to_rgba($color, 0.3),
    };
}

function theme_builder_shadow_value(string $strength): string
{
    return match ($strength) {
        'none' => 'none',
        'soft' => '0 18px 50px rgba(0, 0, 0, 0.34)',
        'medium' => '0 24px 76px rgba(0, 0, 0, 0.48)',
        default => '0 30px 100px rgba(0, 0, 0, 0.55)',
    };
}

function theme_builder_hex_to_rgba(string $hex, float $alpha): string
{
    $hex = theme_builder_validate_color($hex);
    if ($hex === '') {
        $hex = '#ff2525';
    }

    return sprintf(
        'rgba(%d, %d, %d, %.2f)',
        hexdec(substr($hex, 1, 2)),
        hexdec(substr($hex, 3, 2)),
        hexdec(substr($hex, 5, 2)),
        $alpha
    );
}

function theme_builder_fallback_content(): array
{
    $loaded = require __DIR__ . '/site_content.php';

    return is_array($loaded) ? $loaded : [];
}

function theme_builder_fallback_theme(): array
{
    $loaded = require __DIR__ . '/theme.php';

    return is_array($loaded) ? $loaded : [];
}

function theme_builder_revision_snapshot_group(string $group, array $settings, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (function_exists('cms_revision_snapshot_theme_group')) {
        cms_revision_snapshot_theme_group($group, $settings, $actionType, $label);
    }
}

function cms_revision_theme_settings_for_group_safe(string $group): array
{
    if (is_file(__DIR__ . '/site_revisions.php')) {
        require_once __DIR__ . '/site_revisions.php';
        if (function_exists('cms_revision_theme_settings_for_group')) {
            return cms_revision_theme_settings_for_group($group);
        }
    }

    return [];
}
