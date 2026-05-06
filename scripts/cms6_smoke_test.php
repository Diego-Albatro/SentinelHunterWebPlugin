<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/site_editor.php';
require_once __DIR__ . '/../app/site_builder.php';
require_once __DIR__ . '/../app/site_revisions.php';
require_once __DIR__ . '/../app/block_library.php';

$failures = [];

function cms6_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

try {
    cms6_check(cms_tables_available(), 'CMS tables are available', $failures);
    cms6_check(function_exists('block_library_templates'), 'block library helper functions load', $failures);
    cms6_check(function_exists('render_cms_block'), 'public block rendering helper loads', $failures);

    $advancedTypes = [
        'hero_split',
        'security_feature_grid',
        'pricing_matrix',
        'faq_accordion',
        'comparison_table',
        'process_timeline',
        'testimonial_cards',
        'metrics_dashboard',
        'docs_resource_grid',
        'contact_cta_panel',
        'trust_badge_row',
        'code_snippet_panel',
    ];
    $templates = site_builder_templates();
    foreach ($advancedTypes as $type) {
        cms6_check(isset($templates[$type]), "advanced template registered: {$type}", $failures);
        cms6_check(block_library_known_type($type), "advanced block type is known: {$type}", $failures);
    }

    $groups = array_values(array_unique(array_map(static fn (array $template): string => (string)($template['group'] ?? 'Core'), block_library_templates())));
    foreach (['Hero', 'Marketing', 'Pricing', 'Trust', 'Docs', 'Contact', 'Utility'] as $expectedGroup) {
        cms6_check(in_array($expectedGroup, $groups, true), "template group exists: {$expectedGroup}", $failures);
    }

    $structured = site_builder_structured_data_from_post([
        'cards' => [
            ['icon' => 'API', 'title' => 'API discovery', 'body' => 'Find endpoints.', 'severity' => 'Discovery', 'link_text' => 'Docs', 'link_url' => '/docs.php'],
        ],
    ], 'security_feature_grid');
    cms6_check(isset($structured['cards'][0]['link_url']) && $structured['cards'][0]['link_url'] === '/docs.php', 'security feature structured data saves safe URLs', $failures);

    $pricing = site_builder_structured_data_from_post([
        'pricing_matrix' => [
            ['name' => 'Pilot', 'price' => '$99', 'features' => "One target\nClient report", 'highlighted' => '1', 'button_text' => 'Start', 'button_url' => '/pilot-review.php'],
        ],
    ], 'pricing_matrix');
    cms6_check(!empty($pricing['cards'][0]['highlighted']) && count($pricing['cards'][0]['features']) === 2, 'pricing matrix parses highlighted cards and feature lines', $failures);

    $urlErrors = site_builder_validate_structured_urls([
        'docs_resources' => [
            ['title' => 'Bad', 'link_url' => 'javascript:alert(1)'],
        ],
    ]);
    cms6_check($urlErrors !== [], 'unsafe structured block URLs are rejected', $failures);

    $snippetSection = [
        'id' => 0,
        'section_key' => 'snippet',
        'section_type' => 'code_snippet_panel',
        'title' => 'Snippet',
        'subtitle' => 'Escaped example.',
        'eyebrow' => 'Docs',
        'content_json' => json_encode([
            'label' => 'Example',
            'language' => 'html',
            'code' => '<script>alert(1)</script>',
            'copy_label' => 'Copy',
        ], JSON_THROW_ON_ERROR),
    ];
    $snippetHtml = render_cms_block($snippetSection);
    cms6_check(str_contains($snippetHtml, '&lt;script&gt;') && !str_contains($snippetHtml, '<script>alert'), 'code snippets are escaped and not executed', $failures);

    $homePage = site_editor_admin_page_by_slug('home');
    cms6_check(is_array($homePage), 'home page exists for rollback builder test', $failures);

    if (is_array($homePage)) {
        db()->beginTransaction();
        try {
            $sectionId = site_builder_add_section((int)$homePage['id'], 'hero_split', 0);
            $section = site_editor_admin_section_by_id($sectionId);
            cms6_check(is_array($section) && (string)$section['section_type'] === 'hero_split', 'builder can add advanced block in rollback transaction', $failures);

            if (is_array($section)) {
                $data = [
                    'eyebrow' => 'CMS-6',
                    'title' => 'Temporary CMS-6 section',
                    'subtitle' => 'Rollback test',
                    'body' => null,
                    'highlight_text' => null,
                    'image_path' => null,
                    'background_image' => null,
                    'button_primary_text' => null,
                    'button_primary_url' => null,
                    'button_secondary_text' => null,
                    'button_secondary_url' => null,
                    'content_json' => json_encode(block_library_default_content('hero_split'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'is_enabled' => 1,
                    'sort_order' => (int)$section['sort_order'],
                ];
                site_editor_update_section($sectionId, $data, 0);
                $revisionStmt = db()->prepare("SELECT COUNT(*) AS revision_count FROM site_revisions WHERE entity_type = 'section' AND entity_id = :entity_id AND action_type = 'section_update'");
                $revisionStmt->execute([':entity_id' => $sectionId]);
                $revisionRow = $revisionStmt->fetch();
                cms6_check((int)($revisionRow['revision_count'] ?? 0) > 0, 'section update still creates CMS-5 revision snapshot', $failures);
            }

            db()->rollBack();
            cms6_check(!db()->inTransaction(), 'advanced block rollback completed', $failures);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            throw $exception;
        }
    }

    cms6_check(is_file(__DIR__ . '/../docs/block_library.md'), 'advanced block library docs exist', $failures);
    cms6_check(is_file(__DIR__ . '/../public/api/license/activate.php'), 'license API file still present', $failures);
} catch (Throwable $exception) {
    echo 'FAIL CMS-6 smoke test exception: ' . $exception->getMessage() . "\n";
    $failures[] = 'exception';
}

if ($failures !== []) {
    fwrite(STDERR, 'CMS-6 smoke test failed with ' . count($failures) . " issue(s).\n");
    exit(1);
}

echo "PASS CMS-6 smoke test completed.\n";
exit(0);
