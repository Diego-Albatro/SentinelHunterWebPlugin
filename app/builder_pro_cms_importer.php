<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_storage.php';
if (is_file(__DIR__ . '/site_editor.php')) {
    require_once __DIR__ . '/site_editor.php';
}

function builder_pro_cms_import_supported_slugs(): array
{
    return builder_pro_known_page_slugs();
}

function builder_pro_public_slug_to_path(string $slug): string
{
    return builder_pro_public_path_for_slug($slug);
}

function builder_pro_cms_import_report(array $overrides = []): array
{
    return array_merge([
        'ok' => true,
        'imported' => 0,
        'preserved' => 0,
        'skipped' => 0,
        'warnings' => [],
        'pages' => [],
    ], $overrides);
}

function builder_pro_import_known_cms_pages(array $options = []): array
{
    $report = builder_pro_cms_import_report();
    $slugs = isset($options['slugs']) && is_array($options['slugs'])
        ? array_values(array_intersect(array_map('builder_pro_normalize_slug', $options['slugs']), builder_pro_cms_import_supported_slugs()))
        : builder_pro_cms_import_supported_slugs();

    foreach ($slugs as $slug) {
        $result = builder_pro_import_cms_page($slug, $options);
        $report['pages'][$slug] = $result;
        if (($result['action'] ?? '') === 'imported' || ($result['action'] ?? '') === 'would_import') {
            $report['imported']++;
        } elseif (($result['action'] ?? '') === 'preserved') {
            $report['preserved']++;
        } else {
            $report['skipped']++;
        }
        foreach (($result['warnings'] ?? []) as $warning) {
            $report['warnings'][] = $slug . ': ' . $warning;
        }
        if (!($result['ok'] ?? false)) {
            $report['ok'] = false;
        }
    }

    return $report;
}

function builder_pro_import_cms_page(string $slug, array $options = []): array
{
    $slug = builder_pro_normalize_slug($slug);
    $update = !empty($options['update']);
    $dryRun = !empty($options['dry_run']);
    $warnings = [];

    if (!in_array($slug, builder_pro_cms_import_supported_slugs(), true)) {
        return ['ok' => false, 'action' => 'skipped', 'warnings' => ['Unsupported page slug.']];
    }

    $page = builder_pro_cms_page_row($slug);
    if ($page === null) {
        return ['ok' => false, 'action' => 'skipped', 'warnings' => ['CMS page was not found.']];
    }

    if (builder_pro_table_available() && builder_pro_page_exists($slug) && !$update) {
        return ['ok' => true, 'action' => 'preserved', 'warnings' => ['Builder page already exists; use --update to import CMS content.']];
    }

    $sections = builder_pro_cms_sections_for_page((int)$page['id']);
    if ($sections === []) {
        $warnings[] = 'CMS page has no enabled sections; imported with header/footer and fallback content.';
    }

    $json = builder_pro_cms_page_to_builder_json($page, $sections, builder_pro_cms_theme_settings());
    $errors = builder_pro_validate_page_json($json);
    if ($errors !== []) {
        return ['ok' => false, 'action' => 'skipped', 'warnings' => array_merge($warnings, $errors), 'page' => $json];
    }

    if ($dryRun) {
        return ['ok' => true, 'action' => 'would_import', 'warnings' => $warnings, 'page' => $json];
    }

    if (!builder_pro_table_available()) {
        return ['ok' => false, 'action' => 'skipped', 'warnings' => array_merge($warnings, ['builder_pages table is not installed.']), 'page' => $json];
    }

    $save = builder_pro_save_page($slug, $json, 'draft');
    if (!($save['ok'] ?? false) || !($save['saved'] ?? false)) {
        return ['ok' => false, 'action' => 'skipped', 'warnings' => array_merge($warnings, ['Builder page could not be saved.']), 'page' => $json];
    }

    return ['ok' => true, 'action' => 'imported', 'warnings' => $warnings, 'page' => $json];
}

function builder_pro_cms_page_to_builder_json(array $page, array $sections, array $themeSettings = []): array
{
    $slug = builder_pro_normalize_slug((string)($page['slug'] ?? 'home'));
    $title = builder_pro_import_text($page['title'] ?? builder_pro_page_title($slug), builder_pro_page_title($slug));
    $counter = 0;
    $make = function (
        string $type,
        string $name,
        array $content = [],
        array $style = [],
        array $advanced = [],
        array $children = [],
        array $responsive = []
    ) use ($slug, &$counter): array {
        return builder_pro_seed_element($slug, $counter, $type, $name, $content, $style, $advanced, $children, $responsive);
    };

    $pageChildren = [];
    foreach ($sections as $section) {
        if (is_array($section)) {
            $section['page_slug'] = $slug;
            $pageChildren[] = builder_pro_cms_section_to_element($section);
        }
    }
    if ($pageChildren === []) {
        $pageChildren = builder_pro_seed_page_sections($slug, $make);
    }

    return [
        'schema_version' => builder_pro_schema_version(),
        'page' => [
            'slug' => $slug,
            'title' => $title,
            'status' => 'draft',
        ],
        'globals' => [
            'header_id' => 'global_header_' . $slug,
            'footer_id' => 'global_footer_' . $slug,
            'theme_tokens' => builder_pro_cms_theme_tokens($themeSettings),
            'source' => [
                'type' => 'cms_import',
                'label' => 'Imported CMS page',
                'page_id' => (int)($page['id'] ?? 0),
                'imported_at' => gmdate('c'),
            ],
        ],
        'breakpoints' => builder_pro_breakpoints(),
        'tree' => $make(
            'page',
            $title . ' Page',
            [],
            ['display' => 'block', 'background_color' => builder_pro_cms_color($themeSettings['background_color'] ?? '#050505', '#050505')],
            ['custom_classes' => ['builder-page', 'sbp-cms-imported-page']],
            [
                builder_pro_cms_header_element($make, $themeSettings),
                $make(
                    'page_content',
                    'Page Content',
                    [],
                    ['display' => 'block', 'background_color' => builder_pro_cms_color($themeSettings['background_color'] ?? '#050505', '#050505')],
                    ['custom_classes' => ['sbp-page-content', 'sbp-cms-page-content']],
                    $pageChildren
                ),
                builder_pro_cms_footer_element($make, $themeSettings),
            ]
        ),
    ];
}

function builder_pro_cms_section_to_element(array $section): array
{
    $sectionId = (int)($section['id'] ?? 0);
    $sectionKey = builder_pro_import_safe_key((string)($section['section_key'] ?? 'section'));
    $sectionType = builder_pro_import_safe_key((string)($section['section_type'] ?? 'section'));
    $title = builder_pro_import_text($section['title'] ?? '', ucwords(str_replace('_', ' ', $sectionKey)));
    $subtitle = builder_pro_import_text($section['subtitle'] ?? $section['body'] ?? '');
    $eyebrow = builder_pro_import_text($section['eyebrow'] ?? '');
    $children = [];

    if ($eyebrow !== '') {
        $children[] = builder_pro_import_element($section, 'eyebrow', 'text', $title . ' Eyebrow', ['text' => $eyebrow], ['color' => '#ff6b6b', 'typography' => ['weight' => '800']]);
    }
    if ($title !== '') {
        $children[] = builder_pro_import_element($section, 'heading', 'heading', $title . ' Heading', ['text' => $title, 'level' => $sectionType === 'hero' || $sectionType === 'hero_split' ? 1 : 2], ['color' => '#ffffff', 'typography' => ['size' => $sectionType === 'hero' || $sectionType === 'hero_split' ? '56px' : '36px', 'weight' => '800']]);
    }
    if ($subtitle !== '') {
        $children[] = builder_pro_import_element($section, 'summary', 'text', $title . ' Summary', ['text' => $subtitle], ['color' => '#d7d7d7', 'typography' => ['size' => '18px']]);
    }
    $body = builder_pro_import_text($section['body'] ?? '');
    if ($body !== '' && $body !== $subtitle) {
        $children[] = builder_pro_import_element($section, 'body', 'text', $title . ' Body', ['text' => $body], ['color' => '#d7d7d7']);
    }
    foreach (builder_pro_cms_section_buttons($section) as $index => $button) {
        $children[] = builder_pro_import_element($section, 'button_' . (string)$index, 'button', (string)$button['text'], ['button_text' => (string)$button['text'], 'button_url' => (string)$button['url']], ['background_color' => $index === 0 ? '#ff2525' : '#111111', 'color' => '#ffffff', 'radius' => '10px']);
    }
    foreach (['image_path' => 'Image', 'background_image' => 'Background Image'] as $field => $label) {
        $path = builder_pro_import_media_path((string)($section[$field] ?? ''));
        if ($path !== '') {
            $children[] = builder_pro_import_element($section, $field, 'image', $title . ' ' . $label, ['image_path' => $path, 'alt_text' => $title . ' ' . strtolower($label)], ['radius' => '18px']);
        }
    }

    $children = array_merge($children, builder_pro_cms_content_json_to_children($section));
    if (in_array($sectionType, ['media_panel', 'dashboard_mockup', 'radar_panel'], true)) {
        $children[] = builder_pro_cms_component_repeater($section, 'visual_placeholder', 'Imported Visual Placeholder', [
            'placeholder_type' => $sectionType === 'dashboard_mockup' ? 'dashboard' : 'radar',
            'label' => $title !== '' ? $title : 'Visual panel',
        ]);
    }
    if ($children === []) {
        $children[] = builder_pro_import_element($section, 'generic_text', 'text', $title . ' Content', ['text' => 'Imported CMS section.'], ['color' => '#d7d7d7']);
    }

    $advanced = builder_pro_cms_section_source_advanced($section);
    $advanced['anchor_id'] = builder_pro_import_anchor($sectionKey);
    $advanced['custom_classes'] = ['sbp-page-section', 'sbp-cms-import-section', 'cms-source-' . $sectionType];
    $sourceJson = builder_pro_import_clean_source_json(cms_decode_content_json($section, []));
    if ($sourceJson !== []) {
        $sectionContent = ['source_content_json' => $sourceJson];
    } else {
        $sectionContent = [];
    }

    return builder_pro_import_element(
        $section,
        'section',
        'section',
        $title !== '' ? $title : ucwords(str_replace('_', ' ', $sectionKey)),
        $sectionContent,
        ['display' => 'grid', 'gap' => '24px', 'background_color' => '#050505'],
        $advanced,
        [
            builder_pro_import_element(
                $section,
                'container',
                'container',
                'CMS Section: ' . $sectionKey,
                [],
                ['display' => 'grid', 'gap' => '20px'],
                ['custom_classes' => ['container', 'sbp-cms-section-inner']],
                $children
            ),
        ]
    );
}

function builder_pro_cms_content_json_to_children(array $section): array
{
    $type = builder_pro_import_safe_key((string)($section['section_type'] ?? ''));
    $json = builder_pro_import_clean_source_json(cms_decode_content_json($section, []));
    if (!is_array($json) || $json === []) {
        return [];
    }

    return match ($type) {
        'pricing_cards', 'pricing_matrix', 'cards' => builder_pro_cms_pricing_or_cards($section, $json),
        'faq', 'faq_accordion' => builder_pro_cms_faq_children($section, $json),
        'feature_grid', 'security_feature_grid', 'docs_blocks', 'docs_resource_grid', 'contact_cards', 'contact_cta_panel', 'trust_badge_row' => builder_pro_cms_card_children($section, $json),
        'timeline', 'process_timeline', 'stats_strip', 'metrics_dashboard', 'dashboard_mockup' => builder_pro_cms_card_children($section, $json),
        'testimonial_cards' => builder_pro_cms_testimonial_children($section, $json),
        'code_snippet_panel' => builder_pro_cms_code_children($section, $json),
        'comparison_table' => builder_pro_cms_comparison_children($section, $json),
        default => builder_pro_cms_generic_json_children($section, $json),
    };
}

function builder_pro_cms_header_element(callable $make, array $themeSettings): array
{
    $siteName = builder_pro_import_text($themeSettings['logo_text'] ?? $themeSettings['site_name'] ?? 'SentinelHunter', 'SentinelHunter');
    $tagline = builder_pro_import_text($themeSettings['site_tagline'] ?? 'Authorized security review platform', 'Authorized security review platform');
    $ctaText = builder_pro_import_text($themeSettings['primary_nav_cta_text'] ?? 'Start Pilot Review', 'Start Pilot Review');
    $ctaUrl = builder_pro_import_url((string)($themeSettings['primary_nav_cta_url'] ?? '/pilot-review.php')) ?: '/pilot-review.php';
    $navItems = [];
    foreach (['Home' => '/', 'Product' => '/product.php', 'Pricing' => '/pricing.php', 'Pilot Review' => '/pilot-review.php', 'Docs' => '/docs.php', 'Contact' => '/contact.php'] as $label => $url) {
        $navItems[] = $make('nav_item', 'Nav Item: ' . $label, ['text' => $label, 'url' => $url], ['color' => '#f5f5f5']);
    }

    return $make('global_header', 'Global Header', [], ['display' => 'block', 'background_color' => '#070707'], ['custom_classes' => ['sbp-site-header-frame', 'sbp-cms-import-header']], [
        $make('header', 'Header', [], ['display' => 'flex', 'justify_content' => 'space-between', 'align_items' => 'center', 'gap' => '24px', 'background_color' => '#070707'], ['padding' => ['top' => '18px', 'right' => '28px', 'bottom' => '18px', 'left' => '28px'], 'custom_classes' => ['container', 'sbp-site-header']], [
            $make('logo', 'Logo', ['text' => $siteName, 'tagline' => $tagline, 'url' => '/'], ['color' => '#ffffff']),
            $make('nav', 'Primary Navigation', [], ['display' => 'flex', 'align_items' => 'center', 'gap' => '18px'], ['custom_classes' => ['sbp-primary-nav']], $navItems),
            $make('button', 'Header CTA Button', ['button_text' => $ctaText, 'button_url' => $ctaUrl], ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px']),
        ], ['mobile' => ['style' => ['flex_direction' => 'column', 'align_items' => 'stretch', 'gap' => '16px']]]),
    ]);
}

function builder_pro_cms_footer_element(callable $make, array $themeSettings): array
{
    $siteName = builder_pro_import_text($themeSettings['logo_text'] ?? $themeSettings['site_name'] ?? 'SentinelHunter', 'SentinelHunter');
    $tagline = builder_pro_import_text($themeSettings['footer_tagline'] ?? 'SentinelHunter helps teams scope, run, and document authorized security reviews.', 'SentinelHunter helps teams scope, run, and document authorized security reviews.');
    $copyright = builder_pro_import_text($themeSettings['copyright_text'] ?? '(c) {{date.year}} SentinelHunter. All rights reserved.', '(c) {{date.year}} SentinelHunter. All rights reserved.');
    $ctaText = builder_pro_import_text($themeSettings['footer_cta_text'] ?? 'Contact SentinelHunter', 'Contact SentinelHunter');
    $ctaUrl = builder_pro_import_url((string)($themeSettings['footer_cta_url'] ?? '/contact.php')) ?: '/contact.php';

    return $make('global_footer', 'Global Footer', [], ['display' => 'block', 'background_color' => '#070707'], ['custom_classes' => ['sbp-site-footer-frame', 'sbp-cms-import-footer']], [
        $make('footer', 'Footer', [], ['display' => 'grid', 'grid_template_columns' => '2fr repeat(3, minmax(0, 1fr))', 'gap' => '28px', 'background_color' => '#070707', 'color' => '#ffffff'], ['padding' => ['top' => '56px', 'right' => '28px', 'bottom' => '42px', 'left' => '28px'], 'custom_classes' => ['container', 'sbp-site-footer']], [
            $make('footer_column', 'Footer Brand', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '12px'], [], [
                $make('logo', 'Footer Logo', ['text' => $siteName, 'tagline' => 'Raw PHP security portal', 'url' => '/'], ['color' => '#ffffff']),
                $make('text', 'Footer Description', ['text' => $tagline], ['color' => '#d7d7d7']),
                $make('text', 'Copyright Text', ['text' => $copyright], ['color' => '#aaaab5']),
            ]),
            $make('footer_column', 'Platform Links', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '10px'], [], [
                $make('heading', 'Platform Heading', ['text' => 'Platform', 'level' => 3], ['color' => '#ffffff', 'typography' => ['size' => '18px', 'weight' => '800']]),
                $make('footer_nav', 'Platform Footer Nav', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '8px'], [], [
                    $make('nav_item', 'Footer Product Link', ['text' => 'Product', 'url' => '/product.php'], ['color' => '#d7d7d7']),
                    $make('nav_item', 'Footer Pricing Link', ['text' => 'Pricing', 'url' => '/pricing.php'], ['color' => '#d7d7d7']),
                    $make('nav_item', 'Footer Pilot Link', ['text' => 'Pilot Review', 'url' => '/pilot-review.php'], ['color' => '#d7d7d7']),
                ]),
            ]),
            $make('footer_column', 'Resources Links', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '10px'], [], [
                $make('heading', 'Resources Heading', ['text' => 'Resources', 'level' => 3], ['color' => '#ffffff', 'typography' => ['size' => '18px', 'weight' => '800']]),
                $make('footer_nav', 'Resources Footer Nav', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '8px'], [], [
                    $make('nav_item', 'Footer Docs Link', ['text' => 'Docs', 'url' => '/docs.php'], ['color' => '#d7d7d7']),
                    $make('nav_item', 'Footer Contact Link', ['text' => 'Contact', 'url' => '/contact.php'], ['color' => '#d7d7d7']),
                    $make('nav_item', 'Footer Login Link', ['text' => 'Login', 'url' => '/login.php'], ['color' => '#d7d7d7']),
                ]),
            ]),
            $make('footer_column', 'Footer CTA', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '12px'], [], [
                $make('heading', 'Footer CTA Heading', ['text' => 'Ready to scope a review?', 'level' => 3], ['color' => '#ffffff', 'typography' => ['size' => '18px', 'weight' => '800']]),
                $make('button', 'Footer CTA Button', ['button_text' => $ctaText, 'button_url' => $ctaUrl], ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px']),
            ]),
        ], ['mobile' => ['style' => ['grid_template_columns' => '1fr']]]),
    ]);
}

function builder_pro_cms_page_row(string $slug): ?array
{
    try {
        $stmt = db()->prepare('SELECT * FROM site_pages WHERE slug = :slug AND is_published = 1 LIMIT 1');
        $stmt->execute([':slug' => builder_pro_normalize_slug($slug)]);
        $page = $stmt->fetch();

        return is_array($page) ? $page : null;
    } catch (Throwable) {
        return null;
    }
}

function builder_pro_cms_sections_for_page(int $pageId): array
{
    try {
        $stmt = db()->prepare('SELECT * FROM site_sections WHERE page_id = :page_id AND is_enabled = 1 ORDER BY sort_order ASC, id ASC');
        $stmt->execute([':page_id' => $pageId]);

        return $stmt->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function builder_pro_cms_theme_settings(): array
{
    try {
        $stmt = db()->query('SELECT setting_key, setting_value FROM site_theme_settings');
        $settings = [];
        foreach ($stmt->fetchAll() as $row) {
            $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
        }

        return $settings;
    } catch (Throwable) {
        return [];
    }
}

function builder_pro_cms_theme_tokens(array $settings): array
{
    return [
        'primary_color' => builder_pro_cms_color($settings['primary_color'] ?? '#ff2525', '#ff2525'),
        'background_color' => builder_pro_cms_color($settings['background_color'] ?? '#050505', '#050505'),
        'surface_color' => builder_pro_cms_color($settings['surface_color'] ?? $settings['card_background'] ?? '#111111', '#111111'),
        'text_color' => builder_pro_cms_color($settings['text_color'] ?? '#ffffff', '#ffffff'),
    ];
}

function builder_pro_cms_color(mixed $value, string $fallback): string
{
    $value = trim((string)$value);

    return preg_match('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $value) ? strtolower($value) : $fallback;
}

function builder_pro_cms_pricing_or_cards(array $section, array $json): array
{
    $type = builder_pro_import_safe_key((string)($section['section_type'] ?? ''));
    if (in_array($type, ['pricing_cards', 'pricing_matrix'], true)) {
        $cards = builder_pro_import_first_list($json, ['cards', 'pricing_cards', 'items']);

        return $cards === [] ? [] : [
            builder_pro_cms_component_repeater($section, 'pricing_matrix', 'Imported CMS Pricing', ['items' => $cards]),
        ];
    }

    return builder_pro_cms_card_children($section, $json);
}

function builder_pro_cms_card_children(array $section, array $json): array
{
    $cards = builder_pro_import_first_list($json, ['cards', 'features', 'blocks', 'items', 'badges', 'trust_badges', 'stats', 'panels', 'contact_cards']);
    if ($cards === []) {
        return [];
    }

    $type = builder_pro_import_safe_key((string)($section['section_type'] ?? ''));
    $componentType = match ($type) {
        'docs_blocks', 'docs_resource_grid' => 'docs_resource_grid',
        'contact_cards', 'contact_cta_panel' => 'contact_cta_panel',
        'trust_badge_row' => 'trust_badge_row',
        'timeline', 'process_timeline' => 'process_timeline',
        'stats_strip', 'metrics_dashboard', 'dashboard_mockup' => 'metrics_dashboard',
        default => 'feature_grid',
    };

    return [
        builder_pro_cms_component_repeater($section, $componentType, 'Imported CMS Component: ' . ucwords(str_replace('_', ' ', $componentType)), ['items' => $cards]),
    ];
}

function builder_pro_cms_faq_children(array $section, array $json): array
{
    $items = builder_pro_import_first_list($json, ['items', 'faq']);
    if ($items === []) {
        return [];
    }

    return [
        builder_pro_cms_component_repeater($section, 'faq_accordion', 'Imported CMS FAQ', ['items' => $items]),
    ];
}

function builder_pro_cms_testimonial_children(array $section, array $json): array
{
    $items = builder_pro_import_first_list($json, ['testimonials', 'items']);
    $children = [];
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            continue;
        }
        $children[] = builder_pro_import_element($section, 'testimonial_' . (string)$index, 'testimonial', builder_pro_import_text($item['name'] ?? 'Testimonial', 'Testimonial'), [
            'quote' => builder_pro_import_text($item['quote'] ?? ''),
            'name' => builder_pro_import_text($item['name'] ?? ''),
            'role' => builder_pro_import_text($item['role'] ?? ''),
        ], ['background_color' => '#111111', 'color' => '#ffffff', 'radius' => '18px'], ['padding' => '22px']);
    }

    return $children;
}

function builder_pro_cms_code_children(array $section, array $json): array
{
    $code = (string)($json['code'] ?? $json['text'] ?? '');
    if ($code === '') {
        return [];
    }

    return [
        builder_pro_import_element($section, 'code', 'code_snippet', builder_pro_import_text($json['label'] ?? 'Code Snippet', 'Code Snippet'), [
            'label' => builder_pro_import_text($json['label'] ?? ''),
            'language' => substr(preg_replace('/[^a-zA-Z0-9_+-]/', '', (string)($json['language'] ?? 'text')) ?: 'text', 0, 40),
            'code' => builder_pro_import_code($code),
        ], ['background_color' => '#111111', 'color' => '#ffffff', 'radius' => '14px'], ['padding' => '18px']),
    ];
}

function builder_pro_cms_comparison_children(array $section, array $json): array
{
    $columns = is_array($json['columns'] ?? null) ? array_map('builder_pro_import_text', $json['columns']) : [];
    $rows = is_array($json['rows'] ?? null) ? $json['rows'] : [];
    $items = [];
    foreach ($rows as $index => $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = builder_pro_import_text($row[0] ?? 'Comparison Row', 'Comparison Row');
        $items[] = [
            'title' => $label,
            'body' => implode(' / ', array_map('builder_pro_import_text', $row)),
        ];
    }
    if ($items === [] && $columns !== []) {
        $items[] = ['title' => 'Columns', 'body' => implode(' / ', $columns)];
    }

    return builder_pro_cms_card_children($section, ['cards' => $items]);
}

function builder_pro_cms_generic_json_children(array $section, array $json): array
{
    if ($json === []) {
        return [];
    }

    return [
        builder_pro_cms_component_repeater($section, 'visual_placeholder', 'Imported CMS Structured Data', [
            'placeholder_type' => 'media_panel',
            'label' => 'Structured CMS data preserved for this section',
        ]),
    ];
}

function builder_pro_cms_component_repeater(array $section, string $componentType, string $name, array $content): array
{
    $content['component_type'] = builder_pro_import_safe_key($componentType);

    return builder_pro_import_element(
        $section,
        'component_' . builder_pro_import_safe_key($componentType),
        'repeater',
        $name,
        $content,
        ['display' => 'block'],
        ['custom_classes' => ['sbp-cms-component', 'sbp-cms-component-' . builder_pro_import_safe_key($componentType)]]
    );
}

function builder_pro_import_element(
    array $section,
    string $suffix,
    string $type,
    string $name,
    array $content = [],
    array $style = [],
    array $advanced = [],
    array $children = [],
    array $responsive = []
): array {
    $id = builder_pro_import_id((string)($section['id'] ?? '0'), (string)($section['section_key'] ?? 'section'), $type, $suffix);

    return [
        'id' => $id,
        'type' => $type,
        'name' => builder_pro_import_text($name, ucwords(str_replace('_', ' ', $type))),
        'settings' => [
            'content' => builder_pro_import_clean_source_json($content),
            'style' => $style,
            'advanced' => $advanced,
            'responsive' => $responsive,
        ],
        'children' => $children,
    ];
}

function builder_pro_cms_section_buttons(array $section): array
{
    $buttons = [];
    foreach ([['button_primary_text', 'button_primary_url'], ['button_secondary_text', 'button_secondary_url']] as [$textKey, $urlKey]) {
        $text = builder_pro_import_text($section[$textKey] ?? '');
        $url = builder_pro_import_url((string)($section[$urlKey] ?? ''));
        if ($text !== '' && $url !== '') {
            $buttons[] = ['text' => $text, 'url' => $url];
        }
    }

    return $buttons;
}

function builder_pro_cms_section_source_advanced(array $section): array
{
    return [
        'source_section_type' => builder_pro_import_safe_key((string)($section['section_type'] ?? '')),
        'source_section_key' => builder_pro_import_safe_key((string)($section['section_key'] ?? '')),
        'source_page_slug' => builder_pro_import_safe_key((string)($section['page_slug'] ?? '')),
        'source_section_id' => (int)($section['id'] ?? 0),
    ];
}

function builder_pro_import_first_list(array $json, array $keys): array
{
    foreach ($keys as $key) {
        if (isset($json[$key]) && is_array($json[$key])) {
            return $json[$key];
        }
    }

    return [];
}

function builder_pro_import_id(string ...$parts): string
{
    $id = strtolower(implode('_', $parts));
    $id = preg_replace('/[^a-z0-9_-]+/', '_', $id) ?: 'element';
    $id = trim($id, '_-');

    return substr($id !== '' ? $id : 'element', 0, 110);
}

function builder_pro_import_anchor(string $value): string
{
    $value = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $value) ?: 'section';
    $value = trim($value, '-_');
    if ($value === '' || !preg_match('/^[a-zA-Z]/', $value)) {
        $value = 'section-' . $value;
    }

    return substr($value, 0, 110);
}

function builder_pro_import_safe_key(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9_-]+/', '_', $value) ?: '';

    return substr(trim($value, '_-'), 0, 120);
}

function builder_pro_import_text(mixed $value, string $fallback = ''): string
{
    $text = builder_pro_sanitize_text($value);
    if (builder_pro_string_has_unsafe_code($text)) {
        $text = '';
    }

    return $text !== '' ? substr($text, 0, 2000) : $fallback;
}

function builder_pro_import_code(string $value): string
{
    if (builder_pro_string_has_unsafe_code($value)) {
        return builder_pro_sanitize_text($value);
    }

    return substr($value, 0, 20000);
}

function builder_pro_import_url(string $value): string
{
    $value = trim($value);

    return builder_pro_validate_url($value) ? substr($value, 0, 500) : '';
}

function builder_pro_import_media_path(string $value): string
{
    $value = trim(str_replace('\\', '/', $value));

    return builder_pro_validate_media_path($value) ? substr($value, 0, 500) : '';
}

function builder_pro_import_clean_source_json(mixed $value): mixed
{
    if (is_array($value)) {
        $clean = [];
        foreach ($value as $key => $item) {
            $safeKey = is_string($key) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) : $key;
            if (is_string($key) && (str_ends_with($key, '_url') || $key === 'url' || $key === 'href')) {
                $clean[$safeKey] = builder_pro_import_url((string)$item);
            } elseif (is_string($key) && (str_ends_with($key, '_path') || $key === 'image')) {
                $path = builder_pro_import_media_path((string)$item);
                $clean[$safeKey] = $path !== '' ? $path : builder_pro_import_text($item);
            } else {
                $clean[$safeKey] = builder_pro_import_clean_source_json($item);
            }
        }

        return $clean;
    }
    if (is_string($value)) {
        return builder_pro_import_text($value);
    }
    if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
        return $value;
    }

    return builder_pro_import_text($value);
}
