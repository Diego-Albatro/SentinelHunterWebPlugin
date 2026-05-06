<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/theme_builder.php';

$failures = [];

function cms4_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    cms4_check(theme_builder_table_available(), 'site_theme_settings table is available', $failures);
    cms4_check(count(theme_builder_definitions()) >= 30, 'theme setting definitions are registered', $failures);
    cms4_check(array_key_exists('brand', theme_builder_group_labels()), 'theme builder groups load', $failures);
    cms4_check(theme_builder_validate_color('#fff') === '#ffffff', 'short hex colors normalize safely', $failures);
    cms4_check(theme_builder_validate_color('#FF2525') === '#ff2525', 'full hex colors normalize safely', $failures);
    cms4_check(theme_builder_validate_color('red;display:block') === '', 'unsafe color values are rejected', $failures);
    cms4_check(theme_builder_validate_url('/pilot-review.php') === '/pilot-review.php', 'relative URLs validate safely', $failures);
    cms4_check(theme_builder_validate_url('javascript:alert(1)') === '', 'unsafe URLs are rejected', $failures);

    [$choiceErrors] = theme_builder_validate_setting('button_radius', '13px');
    cms4_check($choiceErrors !== [], 'unsafe radius choices are rejected', $failures);

    [$validChoiceErrors, $validChoice] = theme_builder_validate_setting('button_radius', '14px');
    cms4_check($validChoiceErrors === [] && $validChoice === '14px', 'allowed radius choice validates', $failures);

    $css = render_theme_builder_css();
    cms4_check(str_contains($css, '--cms-primary'), 'theme CSS variables render', $failures);
    cms4_check(!str_contains($css, '<script'), 'theme CSS output does not include scripts', $failures);

    $content = theme_builder_public_content(['site' => ['name' => 'Fallback'], 'navigation' => []]);
    cms4_check(($content['site']['name'] ?? '') !== '', 'theme builder can apply public brand content', $failures);

    db()->beginTransaction();
    try {
        $errors = theme_builder_save_settings([
            'site_name' => 'Smoke Sentinel',
            'site_tagline' => 'Smoke test tagline',
            'logo_text' => 'Smoke Sentinel',
            'brand_mark_label' => 'SS',
            'primary_nav_cta_text' => 'Start',
            'primary_nav_cta_url' => '/pilot-review.php',
            'primary_color' => '#ff2525',
            'primary_color_dark' => '#8f0e0e',
            'accent_color' => '#ff4a4a',
            'background_color' => '#030303',
            'surface_color' => '#101010',
            'border_color' => '#2a2a2a',
            'text_color' => '#ffffff',
            'muted_text_color' => '#a8a8a8',
            'danger_color' => '#ff4a4a',
            'success_color' => '#34d399',
            'button_radius' => '10px',
            'card_radius' => '14px',
            'input_radius' => '6px',
            'glow_strength' => 'medium',
            'shadow_strength' => 'strong',
            'border_opacity' => 'medium',
            'base_font_family' => 'system',
            'heading_weight' => '900',
            'container_width' => '1180px',
            'section_spacing' => 'normal',
            'footer_tagline' => 'Smoke footer',
            'footer_cta_text' => 'Review',
            'footer_cta_url' => '/pilot-review.php',
            'footer_disclaimer' => 'Authorized only',
            'copyright_text' => 'Smoke Sentinel.',
            'global_cta_title' => 'Ready',
            'global_cta_body' => 'Start safely',
            'global_cta_primary_text' => 'Start',
            'global_cta_primary_url' => '/pilot-review.php',
            'global_cta_secondary_text' => 'Contact',
            'global_cta_secondary_url' => '/contact.php',
        ], 0);
        cms4_check($errors === [], 'theme settings save in rollback transaction', $failures);

        $badErrors = theme_builder_save_settings(['primary_color' => 'expression(alert(1))'], 0, 'colors');
        cms4_check($badErrors !== [], 'invalid group color save is rejected', $failures);

        db()->rollBack();
        cms4_check(!db()->inTransaction(), 'theme save rollback completed', $failures);
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $exception;
    }

    cms4_check(is_file(__DIR__ . '/../public/admin/theme-builder.php'), 'theme builder admin page exists', $failures);
    cms4_check(is_file(__DIR__ . '/../docs/theme_builder.md'), 'theme builder docs exist', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-4 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-4 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-4 smoke test completed.\n";
exit(0);
