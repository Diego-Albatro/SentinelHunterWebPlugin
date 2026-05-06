<?php
declare(strict_types=1);

function block_library_templates(): array
{
    return [
        'hero_split' => [
            'label' => 'Hero Split',
            'group' => 'Hero',
            'description' => 'Large conversion hero with badges, mini-stats, image, and CTA buttons.',
            'section_type' => 'hero_split',
            'title' => 'Secure every authorized target.',
            'subtitle' => 'SentinelHunter turns API, JavaScript, parameter, and Auth/BOLA discovery into client-ready security review evidence.',
            'eyebrow' => 'SentinelHunter Platform',
            'content_json' => [
                'trust_badges' => [
                    ['icon' => 'SH', 'label' => 'Authorized review', 'body' => 'Designed for scoped testing.'],
                    ['icon' => 'API', 'label' => 'API ready', 'body' => 'Discovery-first scanner output.'],
                ],
                'stats' => [
                    ['value' => '1', 'label' => 'Target', 'description' => 'Per pilot review'],
                    ['value' => 'Report', 'label' => 'Client-ready', 'description' => 'Evidence summary'],
                ],
            ],
        ],
        'security_feature_grid' => [
            'label' => 'Security Feature Grid',
            'group' => 'Marketing',
            'description' => 'Feature cards with severity tags, icons, and optional links.',
            'section_type' => 'security_feature_grid',
            'title' => 'Security discovery that reads like a review.',
            'subtitle' => 'Show the product capabilities that matter to customers evaluating SentinelHunter.',
            'eyebrow' => 'Capabilities',
            'content_json' => [
                'cards' => [
                    ['icon' => 'API', 'title' => 'API discovery', 'body' => 'Find routes, methods, and parameters for authorized targets.', 'severity' => 'Discovery', 'link_text' => 'Read Docs', 'link_url' => '/docs.php'],
                    ['icon' => 'JS', 'title' => 'JavaScript discovery', 'body' => 'Surface endpoints and client-side clues from script assets.', 'severity' => 'Signals', 'link_text' => 'View Product', 'link_url' => '/product.php'],
                    ['icon' => 'AUTH', 'title' => 'Auth/BOLA readiness', 'body' => 'Prepare scoped access-control review evidence without changing scanner logic.', 'severity' => 'Review', 'link_text' => 'Start Pilot', 'link_url' => '/pilot-review.php'],
                ],
            ],
        ],
        'pricing_matrix' => [
            'label' => 'Pricing Matrix',
            'group' => 'Pricing',
            'description' => 'Pricing cards with highlighted plans, feature lists, and CTA buttons.',
            'section_type' => 'pricing_matrix',
            'title' => 'Simple pricing for serious review work.',
            'subtitle' => 'Use this block for pilot offers, package comparisons, or enterprise contact cards.',
            'eyebrow' => 'Pricing',
            'content_json' => [
                'cards' => [
                    [
                        'name' => 'Pilot Security Review',
                        'subtitle' => 'First pilot customers',
                        'price' => '$99-$299',
                        'billing_note' => 'One-time per authorized target.',
                        'badge' => 'Pilot offer',
                        'features' => ['Authorized target review', 'Scanner evidence triage', 'Client-ready report'],
                        'highlighted' => true,
                        'button_text' => 'Start Pilot Review',
                        'button_url' => '/pilot-review.php',
                    ],
                ],
            ],
        ],
        'faq_accordion' => [
            'label' => 'FAQ Accordion',
            'group' => 'Utility',
            'description' => 'Question and answer rows with optional categories.',
            'section_type' => 'faq_accordion',
            'title' => 'Questions before you start?',
            'subtitle' => 'Answer common customer and pilot-review questions.',
            'eyebrow' => 'FAQ',
            'content_json' => [
                'items' => [
                    ['question' => 'Do you run scans without authorization?', 'answer' => 'No. SentinelHunter is intended for authorized security review only.', 'category' => 'Scope'],
                    ['question' => 'Is payment checkout enabled?', 'answer' => 'No. Pilot review intake remains manual until checkout is added later.', 'category' => 'Billing'],
                ],
            ],
        ],
        'comparison_table' => [
            'label' => 'Comparison Table',
            'group' => 'Marketing',
            'description' => 'Editable columns and rows with a recommended column marker.',
            'section_type' => 'comparison_table',
            'title' => 'Compare review workflows.',
            'subtitle' => 'Position SentinelHunter against manual-only or legacy scanner workflows.',
            'eyebrow' => 'Comparison',
            'content_json' => [
                'columns' => ['Capability', 'SentinelHunter', 'Manual-only'],
                'rows' => [
                    ['API and parameter discovery', 'Included', 'Manual effort'],
                    ['Client-ready report output', 'Included', 'Variable'],
                    ['License-backed access', 'Included', 'Not available'],
                ],
                'highlighted_column' => 'SentinelHunter',
            ],
        ],
        'process_timeline' => [
            'label' => 'Process Timeline',
            'group' => 'Marketing',
            'description' => 'Engagement steps with duration and status labels.',
            'section_type' => 'process_timeline',
            'title' => 'From scope to client-ready findings.',
            'subtitle' => 'Explain how a SentinelHunter pilot security review moves through intake, review, and reporting.',
            'eyebrow' => 'Process',
            'content_json' => [
                'items' => [
                    ['icon' => '1', 'step' => 'Scope', 'title' => 'Confirm authorization', 'body' => 'Validate the target, timing, and scope notes.', 'duration' => 'Day 0', 'status' => 'Required'],
                    ['icon' => '2', 'step' => 'Review', 'title' => 'Run guided discovery', 'body' => 'Analyze API, JavaScript, and parameter signals.', 'duration' => 'Day 1', 'status' => 'Active'],
                    ['icon' => '3', 'step' => 'Report', 'title' => 'Deliver evidence', 'body' => 'Prepare a client-ready summary and next steps.', 'duration' => 'Day 2', 'status' => 'Delivery'],
                ],
            ],
        ],
        'testimonial_cards' => [
            'label' => 'Testimonial Cards',
            'group' => 'Trust',
            'description' => 'Quote cards with role/company, rating, and optional avatar path.',
            'section_type' => 'testimonial_cards',
            'title' => 'Trusted review evidence.',
            'subtitle' => 'Use carefully curated customer-safe testimonials or internal proof points.',
            'eyebrow' => 'Trust',
            'content_json' => [
                'testimonials' => [
                    ['quote' => 'SentinelHunter made review evidence easier to explain to non-security stakeholders.', 'name' => 'Pilot Customer', 'role' => 'Security Lead', 'rating' => '5/5', 'image' => ''],
                ],
            ],
        ],
        'metrics_dashboard' => [
            'label' => 'Metrics Dashboard',
            'group' => 'Marketing',
            'description' => 'Dashboard-style metrics and trend panels.',
            'section_type' => 'metrics_dashboard',
            'title' => 'Discovery metrics at a glance.',
            'subtitle' => 'Show high-level scanner output without changing report schema.',
            'eyebrow' => 'Dashboard',
            'content_json' => [
                'panels' => [
                    ['value' => '500+', 'label' => 'Signals', 'trend' => '+12%', 'description' => 'API, JavaScript, and parameter discovery examples.'],
                    ['value' => '23', 'label' => 'Review items', 'trend' => 'triaged', 'description' => 'Manual review candidates for authorized targets.'],
                ],
            ],
        ],
        'docs_resource_grid' => [
            'label' => 'Docs Resource Grid',
            'group' => 'Docs',
            'description' => 'Documentation and resource cards with categories and links.',
            'section_type' => 'docs_resource_grid',
            'title' => 'Find the right setup path.',
            'subtitle' => 'Guide customers through license setup, CLI use, and portal workflows.',
            'eyebrow' => 'Resources',
            'content_json' => [
                'cards' => [
                    ['title' => 'License Setup', 'body' => 'Configure API URL, license key, and response signature handling.', 'category' => 'License', 'link_text' => 'Read Docs', 'link_url' => '/docs.php'],
                    ['title' => 'Pilot Review', 'body' => 'Submit authorized target details and scope notes.', 'category' => 'Pilot', 'link_text' => 'Start Pilot', 'link_url' => '/pilot-review.php'],
                ],
            ],
        ],
        'contact_cta_panel' => [
            'label' => 'Contact CTA Panel',
            'group' => 'Contact',
            'description' => 'Contact-focused panel with support cards and CTA buttons.',
            'section_type' => 'contact_cta_panel',
            'title' => 'Talk to SentinelHunter support.',
            'subtitle' => 'Use this block for contact pages, enterprise CTAs, and pilot handoff messaging.',
            'eyebrow' => 'Contact',
            'content_json' => [
                'support_note' => 'Never share raw license keys or secrets in screenshots or public tickets.',
                'contact_cards' => [
                    ['icon' => '@', 'title' => 'Pilot Review', 'body' => 'Send authorized scope details.', 'link_text' => 'Contact', 'link_url' => '/contact.php'],
                    ['icon' => 'LIC', 'title' => 'License Support', 'body' => 'Request device reset or portal assistance.', 'link_text' => 'Login', 'link_url' => '/login.php'],
                ],
            ],
        ],
        'trust_badge_row' => [
            'label' => 'Trust Badge Row',
            'group' => 'Trust',
            'description' => 'Compact badge row for proof points, safeguards, and assurance copy.',
            'section_type' => 'trust_badge_row',
            'title' => 'Built for authorized security review.',
            'subtitle' => 'Show safe-use and product trust markers.',
            'eyebrow' => 'Assurance',
            'content_json' => [
                'badges' => [
                    ['icon' => 'AUTH', 'label' => 'Authorization first', 'body' => 'Designed for scoped work.'],
                    ['icon' => 'KEY', 'label' => 'License backed', 'body' => 'Portal-controlled scanner access.'],
                    ['icon' => 'REPORT', 'label' => 'Client ready', 'body' => 'Readable evidence summaries.'],
                ],
            ],
        ],
        'code_snippet_panel' => [
            'label' => 'Code Snippet Panel',
            'group' => 'Utility',
            'description' => 'Escaped code/documentation snippet with optional copy button.',
            'section_type' => 'code_snippet_panel',
            'title' => 'License API example.',
            'subtitle' => 'Show safe documentation snippets without executing user-provided code.',
            'eyebrow' => 'Example',
            'content_json' => [
                'label' => 'POST /api/license/verify.php',
                'language' => 'json',
                'code' => "{\n  \"license_key\": \"SH-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX\",\n  \"device_fingerprint\": \"derived-client-fingerprint\"\n}",
                'copy_label' => 'Copy',
            ],
        ],
    ];
}

function block_library_template(string $type): ?array
{
    $templates = block_library_templates();

    return $templates[$type] ?? null;
}

function block_library_default_content(string $type): array
{
    $template = block_library_template($type);

    return is_array($template) ? (array)($template['content_json'] ?? []) : [];
}

function block_library_known_type(string $type): bool
{
    $legacyTypes = [
        'hero',
        'feature_grid',
        'stats_strip',
        'pricing_cards',
        'faq',
        'docs_blocks',
        'contact_cards',
        'cta_banner',
        'timeline',
        'comparison_table',
        'dashboard_mockup',
        'media_panel',
        'text_panel',
        'cards',
    ];

    return isset(block_library_templates()[$type]) || in_array($type, $legacyTypes, true);
}

function block_library_structured_data_from_post(array $input, string $sectionType): array
{
    return match ($sectionType) {
        'hero_split' => [
            'trust_badges' => block_library_repeater_rows($input, 'trust_badges', ['icon', 'label', 'body']),
            'stats' => block_library_repeater_rows($input, 'stats', ['value', 'label', 'description']),
        ],
        'security_feature_grid' => ['cards' => block_library_repeater_rows($input, 'cards', ['icon', 'title', 'body', 'severity', 'link_text', 'link_url'])],
        'pricing_matrix' => ['cards' => block_library_pricing_rows($input)],
        'faq_accordion' => ['items' => block_library_repeater_rows($input, 'faq_advanced', ['question', 'answer', 'category'])],
        'comparison_table' => block_library_table_from_post($input),
        'process_timeline' => ['items' => block_library_repeater_rows($input, 'process_timeline', ['icon', 'step', 'title', 'body', 'duration', 'status'])],
        'testimonial_cards' => ['testimonials' => block_library_repeater_rows($input, 'testimonials', ['quote', 'name', 'role', 'rating', 'image'])],
        'metrics_dashboard' => ['panels' => block_library_repeater_rows($input, 'metrics', ['value', 'label', 'trend', 'description'])],
        'docs_resource_grid' => ['cards' => block_library_repeater_rows($input, 'docs_resources', ['title', 'body', 'category', 'link_text', 'link_url'])],
        'contact_cta_panel' => block_library_contact_cta_from_post($input),
        'trust_badge_row' => ['badges' => block_library_repeater_rows($input, 'trust_badges', ['icon', 'label', 'body'])],
        'code_snippet_panel' => block_library_code_snippet_from_post($input),
        default => [],
    };
}

function block_library_validate_structured_urls(array $input): array
{
    $errors = [];
    block_library_collect_url_errors($input, $errors);

    return $errors;
}

function block_library_collect_url_errors(mixed $value, array &$errors): void
{
    if ($errors !== []) {
        return;
    }

    if (!is_array($value)) {
        return;
    }

    foreach ($value as $key => $item) {
        if (is_array($item)) {
            block_library_collect_url_errors($item, $errors);
            continue;
        }

        $field = is_string($key) ? $key : '';
        if (!in_array($field, ['link_url', 'button_url', 'primary_url', 'secondary_url', 'url'], true)) {
            continue;
        }

        $url = trim((string)$item);
        if ($url !== '' && block_library_safe_public_url($url) === '') {
            $errors[] = 'Structured block URLs must be safe relative, anchor, mailto, tel, or HTTP(S) URLs.';
            return;
        }
    }
}

function block_library_repeater_rows(array $input, string $group, array $fields): array
{
    $groupInput = $input[$group] ?? [];
    if (!is_array($groupInput)) {
        return [];
    }

    $rows = [];
    foreach (array_slice($groupInput, 0, 30) as $row) {
        if (!is_array($row)) {
            continue;
        }

        $clean = [];
        $hasValue = false;
        foreach ($fields as $field) {
            $value = trim((string)($row[$field] ?? ''));
            if ($value !== '') {
                $hasValue = true;
            }
            $clean[$field] = in_array($field, ['link_url', 'button_url'], true)
                ? block_library_safe_public_url($value)
                : $value;
        }

        if ($hasValue) {
            $rows[] = $clean;
        }
    }

    return $rows;
}

function block_library_pricing_rows(array $input): array
{
    $rows = block_library_repeater_rows($input, 'pricing_matrix', ['name', 'subtitle', 'price', 'billing_note', 'badge', 'features', 'highlighted', 'button_text', 'button_url']);

    return array_map(static function (array $row): array {
        $features = preg_split('/\r\n|\r|\n/', (string)($row['features'] ?? '')) ?: [];
        $features = array_values(array_filter(array_map('trim', $features), static fn (string $line): bool => $line !== ''));
        $highlighted = in_array(strtolower((string)($row['highlighted'] ?? '')), ['1', 'yes', 'true', 'highlighted'], true);

        return [
            'label' => $row['name'] ?? '',
            'name' => $row['name'] ?? '',
            'subtitle' => $row['subtitle'] ?? '',
            'price' => $row['price'] ?? '',
            'note' => $row['billing_note'] ?? '',
            'billing_note' => $row['billing_note'] ?? '',
            'badge' => $row['badge'] ?? '',
            'features' => $features,
            'highlighted' => $highlighted,
            'featured' => $highlighted,
            'cta' => [
                'label' => $row['button_text'] ?? 'Start Pilot Review',
                'href' => $row['button_url'] ?? '/pilot-review.php',
                'variant' => 'primary',
            ],
            'button_text' => $row['button_text'] ?? '',
            'button_url' => $row['button_url'] ?? '',
        ];
    }, $rows);
}

function block_library_contact_cta_from_post(array $input): array
{
    $cta = is_array($input['contact_cta'] ?? null) ? $input['contact_cta'] : [];

    return [
        'support_note' => trim((string)($cta['support_note'] ?? '')),
        'contact_cards' => block_library_repeater_rows($input, 'contact_cards_advanced', ['icon', 'title', 'body', 'link_text', 'link_url']),
    ];
}

function block_library_code_snippet_from_post(array $input): array
{
    $snippet = is_array($input['code_snippet'] ?? null) ? $input['code_snippet'] : [];

    return [
        'label' => trim((string)($snippet['label'] ?? 'Code snippet')),
        'language' => substr(preg_replace('/[^a-z0-9_+#.-]/i', '', (string)($snippet['language'] ?? 'text')) ?: 'text', 0, 40),
        'code' => substr((string)($snippet['code'] ?? ''), 0, 20000),
        'copy_label' => trim((string)($snippet['copy_label'] ?? 'Copy')),
    ];
}

function block_library_table_from_post(array $input): array
{
    if (function_exists('site_builder_table_from_post')) {
        $table = site_builder_table_from_post($input);
    } else {
        $columnsText = trim((string)($input['table_columns'] ?? ''));
        $rowsText = trim((string)($input['table_rows'] ?? ''));
        $table = [
            'columns' => $columnsText !== '' ? array_map('trim', explode('|', $columnsText)) : [],
            'rows' => [],
        ];
        foreach (preg_split('/\r\n|\r|\n/', $rowsText) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $table['rows'][] = array_map('trim', explode('|', $line));
            }
        }
    }

    $highlightedColumn = trim((string)($input['table_highlighted_column'] ?? ''));
    if ($highlightedColumn !== '') {
        $table['highlighted_column'] = substr($highlightedColumn, 0, 120);
    }

    return $table;
}

function block_library_safe_public_url(string $url): string
{
    if (function_exists('site_builder_validate_public_url')) {
        return site_builder_validate_public_url($url);
    }

    $url = trim($url);
    if ($url === '') {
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

function render_cms_page_extra_blocks(string $slug, array $skipSectionKeys = []): string
{
    if (!function_exists('cms_get_sections_for_page')) {
        return '';
    }

    $skip = array_fill_keys(array_filter(array_map('strval', $skipSectionKeys), static fn (string $key): bool => $key !== ''), true);
    $html = '';
    foreach (cms_get_sections_for_page($slug) as $section) {
        $sectionKey = (string)($section['section_key'] ?? '');
        if ($sectionKey === '' || isset($skip[$sectionKey])) {
            continue;
        }
        $html .= render_cms_block($section);
    }

    return $html;
}

function render_cms_block(?array $section, array $fallback = []): string
{
    if ($section === null) {
        return '';
    }

    $type = (string)($section['section_type'] ?? '');
    if (!block_library_known_type($type)) {
        return '';
    }

    $json = function_exists('cms_decode_content_json') ? cms_decode_content_json($section, []) : [];
    $json = is_array($json) ? $json : $fallback;
    $title = trim((string)($section['title'] ?? ''));
    $subtitle = trim((string)($section['subtitle'] ?? $section['body'] ?? ''));
    $eyebrow = trim((string)($section['eyebrow'] ?? ''));
    $classType = preg_replace('/[^a-z0-9_-]/i', '-', $type) ?: 'block';
    $previewClasses = function_exists('cms_preview_section_classes') ? cms_preview_section_classes($section) : '';
    $previewAttrs = function_exists('cms_preview_section_attrs') ? cms_preview_section_attrs($section) : '';
    $editLink = function_exists('cms_admin_preview_edit_link') ? cms_admin_preview_edit_link($section) : '';

    $inner = match ($type) {
        'hero_split', 'hero' => block_library_render_hero($section, $json, $title, $subtitle, $eyebrow),
        'security_feature_grid', 'feature_grid', 'docs_blocks', 'contact_cards', 'docs_resource_grid' => block_library_render_cards($json, $title, $subtitle, $eyebrow),
        'pricing_matrix', 'pricing_cards' => block_library_render_pricing($json, $title, $subtitle, $eyebrow),
        'faq_accordion', 'faq' => block_library_render_faq($json, $title, $subtitle, $eyebrow),
        'comparison_table' => block_library_render_table($json, $title, $subtitle, $eyebrow),
        'process_timeline', 'timeline' => block_library_render_timeline($json, $title, $subtitle, $eyebrow),
        'testimonial_cards' => block_library_render_testimonials($json, $title, $subtitle, $eyebrow),
        'metrics_dashboard', 'dashboard_mockup', 'stats_strip' => block_library_render_metrics($json, $title, $subtitle, $eyebrow),
        'trust_badge_row' => block_library_render_badges($json, $title, $subtitle, $eyebrow),
        'contact_cta_panel' => block_library_render_contact_cta($json, $title, $subtitle, $eyebrow),
        'code_snippet_panel' => block_library_render_code_snippet($json, $title, $subtitle, $eyebrow),
        'cta_banner', 'media_panel', 'text_panel' => block_library_render_text_panel($section, $title, $subtitle, $eyebrow),
        default => '',
    };

    if ($inner === '') {
        return '';
    }

    return '<section class="section cms-block cms-block--' . e((string)$classType) . e($previewClasses) . '"' . $previewAttrs . '>' . $inner . $editLink . '</section>';
}

function block_library_render_heading(string $title, string $subtitle, string $eyebrow): string
{
    $html = '<div class="container section-heading">';
    if ($eyebrow !== '') {
        $html .= '<p class="eyebrow">' . e($eyebrow) . '</p>';
    }
    if ($title !== '') {
        $html .= '<h2>' . e($title) . '</h2>';
    }
    if ($subtitle !== '') {
        $html .= '<p>' . e($subtitle) . '</p>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_hero(array $section, array $json, string $title, string $subtitle, string $eyebrow): string
{
    $buttons = [];
    foreach ([['button_primary_text', 'button_primary_url', 'primary'], ['button_secondary_text', 'button_secondary_url', 'secondary']] as [$textKey, $urlKey, $variant]) {
        $text = trim((string)($section[$textKey] ?? ''));
        $url = trim((string)($section[$urlKey] ?? ''));
        if ($text !== '' && $url !== '') {
            $buttons[] = ['label' => $text, 'href' => $url, 'variant' => $variant];
        }
    }

    $html = '<div class="container hero-grid"><div class="hero-copy">';
    if ($eyebrow !== '') {
        $html .= '<p class="eyebrow">' . e($eyebrow) . '</p>';
    }
    $html .= '<h1>' . e($title !== '' ? $title : 'SentinelHunter') . '</h1>';
    if ($subtitle !== '') {
        $html .= '<p>' . e($subtitle) . '</p>';
    }
    if ($buttons !== [] && function_exists('render_button_group')) {
        $html .= render_button_group($buttons, 'button-row');
    }

    $badges = block_library_first_list($json, ['trust_badges', 'badges']);
    if ($badges !== []) {
        $html .= '<div class="signal-row">';
        foreach (array_slice($badges, 0, 3) as $badge) {
            if (!is_array($badge)) {
                continue;
            }
            $html .= '<div class="signal-item"><span class="signal-dot">' . e((string)($badge['icon'] ?? 'SH')) . '</span><span>' . e((string)($badge['label'] ?? 'Trust')) . '<small>' . e((string)($badge['body'] ?? '')) . '</small></span></div>';
        }
        $html .= '</div>';
    }
    $html .= '</div><div class="cyber-visual" aria-hidden="true">';
    $image = function_exists('render_editable_section_image') ? render_editable_section_image($section, 'cms-section-image cms-section-image--hero') : '';
    $html .= $image !== '' ? $image : '<div class="cyber-symbol cyber-symbol--lock"></div>';
    $html .= '</div></div>';

    $stats = block_library_first_list($json, ['stats']);
    if ($stats !== []) {
        $html .= '<div class="container stats-strip cms-block__mini-stats">';
        foreach (array_slice($stats, 0, 4) as $stat) {
            if (!is_array($stat)) {
                continue;
            }
            $html .= '<div class="stat-card"><strong>' . e((string)($stat['value'] ?? '')) . '</strong><span>' . e((string)($stat['label'] ?? '')) . '</span></div>';
        }
        $html .= '</div>';
    }

    return $html;
}

function block_library_render_cards(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $cards = block_library_first_list($json, ['cards', 'features', 'blocks', 'items']);
    if ($cards === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container feature-grid cms-block-grid">';
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }
        $body = (string)($card['body'] ?? $card['text'] ?? $card['description'] ?? '');
        $html .= '<article class="feature-card">';
        $html .= '<span class="icon-badge" aria-hidden="true">' . e((string)($card['icon'] ?? $card['category'] ?? '+')) . '</span>';
        if (trim((string)($card['severity'] ?? $card['category'] ?? '')) !== '') {
            $html .= '<p class="badge">' . e((string)($card['severity'] ?? $card['category'])) . '</p>';
        }
        $html .= '<h3>' . e((string)($card['title'] ?? '')) . '</h3><p>' . e($body) . '</p>';
        $linkText = trim((string)($card['link_text'] ?? ''));
        $linkUrl = block_library_safe_public_url((string)($card['link_url'] ?? ''));
        if ($linkText !== '' && $linkUrl !== '') {
            $html .= '<a class="card-link" href="' . e(function_exists('link_url') ? link_url($linkUrl) : $linkUrl) . '">' . e($linkText) . ' -></a>';
        }
        $html .= '</article>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_pricing(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $cards = block_library_first_list($json, ['cards', 'pricing_cards', 'items']);
    if ($cards === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container pricing-grid">';
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }
        $featured = !empty($card['featured']) || !empty($card['highlighted']) || trim((string)($card['badge'] ?? '')) !== '';
        $html .= '<article class="pricing-card price-card' . ($featured ? ' pricing-card--featured price-card--featured' : '') . '">';
        if (trim((string)($card['badge'] ?? '')) !== '') {
            $html .= '<span class="pricing-card__label">' . e((string)$card['badge']) . '</span>';
        }
        $html .= '<h3>' . e((string)($card['name'] ?? $card['label'] ?? 'Plan')) . '</h3>';
        $html .= '<h2>' . e((string)($card['price'] ?? '')) . '</h2>';
        $html .= '<p class="price-card__note">' . e((string)($card['billing_note'] ?? $card['note'] ?? $card['subtitle'] ?? '')) . '</p>';
        $html .= '<ul class="check-list">';
        foreach ((array)($card['features'] ?? []) as $feature) {
            $html .= '<li>' . e((string)$feature) . '</li>';
        }
        $html .= '</ul>';
        $buttonText = (string)($card['button_text'] ?? $card['cta']['label'] ?? '');
        $buttonUrl = block_library_safe_public_url((string)($card['button_url'] ?? $card['cta']['href'] ?? ''));
        if ($buttonText !== '' && $buttonUrl !== '' && function_exists('render_button')) {
            $html .= render_button(['label' => $buttonText, 'href' => $buttonUrl, 'variant' => 'primary']);
        }
        $html .= '</article>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_faq(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $items = block_library_first_list($json, ['items', 'faq']);
    if ($items === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container faq-grid" data-accordion>';
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            continue;
        }
        $html .= '<div class="faq-item' . ($index === 0 ? ' is-open' : '') . '">';
        $html .= '<button class="faq-question" type="button"><span>' . e((string)($item['question'] ?? 'Question')) . '</span><span>+</span></button>';
        $html .= '<div class="faq-answer"><p>' . e((string)($item['answer'] ?? '')) . '</p></div></div>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_table(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $columns = is_array($json['columns'] ?? null) ? $json['columns'] : [];
    $rows = is_array($json['rows'] ?? null) ? $json['rows'] : [];
    if ($columns === [] || $rows === []) {
        return '';
    }

    $highlighted = (string)($json['highlighted_column'] ?? '');
    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container table-wrap"><table class="table"><thead><tr>';
    foreach ($columns as $column) {
        $class = $highlighted !== '' && (string)$column === $highlighted ? ' class="is-highlighted-column"' : '';
        $html .= '<th' . $class . '>' . e((string)$column) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>' . e((string)$cell) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';

    return $html;
}

function block_library_render_timeline(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $items = block_library_first_list($json, ['items', 'timeline']);
    if ($items === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container timeline">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $html .= '<article class="timeline-step glass-card"><strong>' . e((string)($item['icon'] ?? $item['step'] ?? '1')) . '</strong>';
        $html .= '<p class="badge">' . e((string)($item['duration'] ?? $item['status'] ?? $item['step'] ?? 'Step')) . '</p>';
        $html .= '<h3>' . e((string)($item['title'] ?? '')) . '</h3><p>' . e((string)($item['body'] ?? '')) . '</p></article>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_testimonials(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $items = block_library_first_list($json, ['testimonials', 'items']);
    if ($items === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container feature-grid feature-grid--six cms-block-grid">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $html .= '<article class="feature-card"><span class="badge">' . e((string)($item['rating'] ?? 'Review')) . '</span>';
        $html .= '<p>"' . e((string)($item['quote'] ?? '')) . '"</p>';
        $html .= '<h3>' . e((string)($item['name'] ?? '')) . '</h3><p>' . e((string)($item['role'] ?? '')) . '</p></article>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_metrics(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $items = block_library_first_list($json, ['panels', 'stats', 'items']);
    if ($items === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container stats-strip">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $html .= '<div class="stat-card"><span class="badge">' . e((string)($item['trend'] ?? $item['icon'] ?? 'Metric')) . '</span><div><strong>' . e((string)($item['value'] ?? '')) . '</strong><span>' . e((string)($item['label'] ?? $item['description'] ?? '')) . '</span></div></div>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_badges(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $badges = block_library_first_list($json, ['badges', 'trust_badges']);
    if ($badges === []) {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container trust-row">';
    foreach ($badges as $badge) {
        if (!is_array($badge)) {
            continue;
        }
        $html .= '<div class="signal-item"><span class="signal-dot">' . e((string)($badge['icon'] ?? 'SH')) . '</span><span>' . e((string)($badge['label'] ?? 'Badge')) . '<small>' . e((string)($badge['body'] ?? '')) . '</small></span></div>';
    }
    $html .= '</div>';

    return $html;
}

function block_library_render_contact_cta(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $html = '<div class="container promo-band"><div>';
    if ($eyebrow !== '') {
        $html .= '<p class="eyebrow">' . e($eyebrow) . '</p>';
    }
    $html .= '<h2>' . e($title) . '</h2><p>' . e($subtitle) . '</p>';
    if (trim((string)($json['support_note'] ?? '')) !== '') {
        $html .= '<p class="form-note">' . e((string)$json['support_note']) . '</p>';
    }
    $html .= '</div></div>';
    $cards = block_library_first_list($json, ['contact_cards', 'cards']);
    if ($cards !== []) {
        $html .= '<div class="container contact-card-grid cms-block-grid">';
        foreach ($cards as $card) {
            if (!is_array($card)) {
                continue;
            }
            $html .= '<article class="feature-card"><span class="icon-badge">' . e((string)($card['icon'] ?? '@')) . '</span><h3>' . e((string)($card['title'] ?? '')) . '</h3><p>' . e((string)($card['body'] ?? '')) . '</p>';
            $linkText = trim((string)($card['link_text'] ?? ''));
            $linkUrl = block_library_safe_public_url((string)($card['link_url'] ?? ''));
            if ($linkText !== '' && $linkUrl !== '') {
                $html .= '<a class="card-link" href="' . e(function_exists('link_url') ? link_url($linkUrl) : $linkUrl) . '">' . e($linkText) . ' -></a>';
            }
            $html .= '</article>';
        }
        $html .= '</div>';
    }

    return $html;
}

function block_library_render_code_snippet(array $json, string $title, string $subtitle, string $eyebrow): string
{
    $code = (string)($json['code'] ?? '');
    if ($code === '') {
        return '';
    }

    $html = block_library_render_heading($title, $subtitle, $eyebrow);
    $html .= '<div class="container code-card cms-code-card">';
    $html .= '<div class="cms-code-card__head"><span class="badge">' . e((string)($json['label'] ?? $json['language'] ?? 'Code')) . '</span>';
    $html .= '<button class="button button--ghost" type="button" data-copy-code>' . e((string)($json['copy_label'] ?? 'Copy')) . '</button></div>';
    $html .= '<pre><code>' . e($code) . '</code></pre></div>';

    return $html;
}

function block_library_render_text_panel(array $section, string $title, string $subtitle, string $eyebrow): string
{
    $body = trim((string)($section['body'] ?? ''));
    $html = '<div class="container promo-band"><div>';
    if ($eyebrow !== '') {
        $html .= '<p class="eyebrow">' . e($eyebrow) . '</p>';
    }
    $html .= '<h2>' . e($title) . '</h2>';
    if ($subtitle !== '') {
        $html .= '<p>' . e($subtitle) . '</p>';
    }
    if ($body !== '') {
        $html .= '<p>' . e($body) . '</p>';
    }
    $html .= '</div></div>';

    return $html;
}

function block_library_first_list(array $json, array $keys): array
{
    foreach ($keys as $key) {
        if (isset($json[$key]) && is_array($json[$key])) {
            return $json[$key];
        }
    }

    return [];
}
