<?php
declare(strict_types=1);

if (is_file(__DIR__ . '/block_library.php')) {
    require_once __DIR__ . '/block_library.php';
}

function site_builder_templates(): array
{
    $templates = [
        'hero' => [
            'label' => 'Hero',
            'section_type' => 'hero',
            'title' => 'New hero section',
            'subtitle' => 'Describe the page promise here.',
            'eyebrow' => 'SentinelHunter',
            'content_json' => [],
        ],
        'feature_grid' => [
            'label' => 'Feature Grid',
            'section_type' => 'feature_grid',
            'title' => 'Feature grid',
            'subtitle' => 'Show key product capabilities.',
            'eyebrow' => 'Capabilities',
            'content_json' => [
                'cards' => [
                    ['icon' => '+', 'title' => 'Discovery', 'body' => 'Describe the capability.', 'link_text' => 'Learn More', 'link_url' => '/docs.php'],
                ],
            ],
        ],
        'stats_strip' => [
            'label' => 'Stats Strip',
            'section_type' => 'stats_strip',
            'title' => 'Stats strip',
            'subtitle' => 'Highlight outcome metrics.',
            'eyebrow' => 'Proof',
            'content_json' => [
                'stats' => [
                    ['icon' => 'S', 'value' => '1', 'label' => 'Authorized target', 'description' => 'Pilot scope'],
                    ['icon' => 'R', 'value' => 'Reports', 'label' => 'Client-ready output', 'description' => 'JSON and HTML'],
                ],
            ],
        ],
        'pricing_cards' => [
            'label' => 'Pricing Cards',
            'section_type' => 'pricing_cards',
            'title' => 'Pricing cards',
            'subtitle' => 'Manual pricing options.',
            'eyebrow' => 'Pricing',
            'content_json' => [
                'cards' => [
                    [
                        'name' => 'Pilot Review',
                        'subtitle' => 'One authorized target',
                        'price' => '$99-$299',
                        'billing_note' => 'One-time per authorized target.',
                        'badge' => 'Popular',
                        'features' => ['Authorized scan of 1 target', 'Client-ready report'],
                        'button_text' => 'Start Pilot Review',
                        'button_url' => '/pilot-review.php',
                    ],
                ],
            ],
        ],
        'faq' => [
            'label' => 'FAQ',
            'section_type' => 'faq',
            'title' => 'FAQ',
            'subtitle' => 'Common questions.',
            'eyebrow' => 'FAQ',
            'content_json' => [
                'items' => [
                    ['question' => 'Can I pay online today?', 'answer' => 'No. Manual review remains required.'],
                ],
            ],
        ],
        'docs_blocks' => [
            'label' => 'Docs Blocks',
            'section_type' => 'docs_blocks',
            'title' => 'Documentation blocks',
            'subtitle' => 'Help users find the right setup guide.',
            'eyebrow' => 'Docs',
            'content_json' => [
                'blocks' => [
                    ['title' => 'Getting Started', 'text' => 'Configure the portal, seed plans, and verify pages.'],
                ],
                'categories' => ['Getting Started', 'License Setup', 'API Reference'],
            ],
        ],
        'contact_cards' => [
            'label' => 'Contact Cards',
            'section_type' => 'contact_cards',
            'title' => 'Contact cards',
            'subtitle' => 'Show support options.',
            'eyebrow' => 'Support',
            'content_json' => [
                'cards' => [
                    ['icon' => '@', 'title' => 'Email Us', 'body' => 'Send scoped review questions.'],
                ],
            ],
        ],
        'cta_banner' => [
            'label' => 'CTA Banner',
            'section_type' => 'cta_banner',
            'title' => 'Ready to start?',
            'subtitle' => 'Request a pilot security review.',
            'eyebrow' => 'Next Step',
            'content_json' => [],
        ],
        'timeline' => [
            'label' => 'Timeline',
            'section_type' => 'timeline',
            'title' => 'Timeline',
            'subtitle' => 'Show the engagement process.',
            'eyebrow' => 'Process',
            'content_json' => [
                'items' => [
                    ['icon' => '1', 'step' => 'Analyze', 'title' => 'Analyze', 'body' => 'Confirm scope and evidence.'],
                    ['icon' => '2', 'step' => 'Evaluate', 'title' => 'Evaluate', 'body' => 'Review discovery output.'],
                ],
            ],
        ],
        'comparison_table' => [
            'label' => 'Comparison Table',
            'section_type' => 'comparison_table',
            'title' => 'Comparison table',
            'subtitle' => 'Compare capabilities.',
            'eyebrow' => 'Compare',
            'content_json' => [
                'columns' => ['Capability', 'SentinelHunter', 'Legacy Scanner'],
                'rows' => [
                    ['API discovery', 'Yes', 'Limited'],
                    ['Client-ready reports', 'Yes', 'Partial'],
                ],
            ],
        ],
        'dashboard_mockup' => [
            'label' => 'Dashboard Mockup',
            'section_type' => 'dashboard_mockup',
            'title' => 'Dashboard preview',
            'subtitle' => 'Show a control-room style product preview.',
            'eyebrow' => 'Preview',
            'content_json' => [
                'panels' => [
                    ['label' => 'Signals', 'value' => '1,247', 'description' => 'Discovery output'],
                ],
            ],
        ],
        'media_panel' => [
            'label' => 'Media Panel',
            'section_type' => 'media_panel',
            'title' => 'Media panel',
            'subtitle' => 'Pair copy with an uploaded image.',
            'eyebrow' => 'Media',
            'content_json' => [],
        ],
        'text_panel' => [
            'label' => 'Text Panel',
            'section_type' => 'text_panel',
            'title' => 'Text panel',
            'subtitle' => 'Add supporting page copy.',
            'eyebrow' => 'Details',
            'content_json' => [],
        ],
    ];

    if (function_exists('block_library_templates')) {
        return array_merge($templates, block_library_templates());
    }

    return $templates;
}

function site_builder_template(string $templateKey): ?array
{
    $templates = site_builder_templates();

    return $templates[$templateKey] ?? null;
}

function site_builder_public_slug(string $slug): string
{
    if (function_exists('cms_public_page_path_for_slug')) {
        return cms_public_page_path_for_slug($slug);
    }

    return match ($slug) {
        'home' => '/index.php',
        'pilot_review' => '/pilot-review.php',
        default => '/' . str_replace('_', '-', $slug) . '.php',
    };
}

function site_builder_section_type_label(string $type): string
{
    foreach (site_builder_templates() as $template) {
        if (($template['section_type'] ?? '') === $type) {
            return (string)$template['label'];
        }
    }

    return ucwords(str_replace('_', ' ', $type));
}

function site_builder_next_sort_order(int $pageId): int
{
    $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) AS max_sort FROM site_sections WHERE page_id = :page_id');
    $stmt->execute([':page_id' => $pageId]);
    $row = $stmt->fetch();

    return ((int)($row['max_sort'] ?? 0)) + 10;
}

function site_builder_unique_section_key(int $pageId, string $baseKey): string
{
    $baseKey = cms_normalize_key($baseKey, 90);
    if ($baseKey === '') {
        $baseKey = 'section';
    }

    for ($i = 1; $i <= 100; $i++) {
        $candidate = $baseKey . '_' . gmdate('YmdHis') . ($i > 1 ? '_' . $i : '');
        $stmt = db()->prepare('SELECT id FROM site_sections WHERE page_id = :page_id AND section_key = :section_key LIMIT 1');
        $stmt->execute([':page_id' => $pageId, ':section_key' => $candidate]);
        if (!$stmt->fetch()) {
            return $candidate;
        }
    }

    throw new RuntimeException('Could not create a unique section key.');
}

function site_builder_add_section(int $pageId, string $templateKey, int $adminId): int
{
    $template = site_builder_template($templateKey);
    if ($template === null) {
        throw new InvalidArgumentException('Unknown section template.');
    }

    $sectionKey = site_builder_unique_section_key($pageId, (string)$template['section_type']);
    $stmt = db()->prepare(
        'INSERT INTO site_sections
         (page_id, section_key, section_type, title, subtitle, eyebrow, content_json, is_enabled, sort_order, created_at, updated_at)
         VALUES
         (:page_id, :section_key, :section_type, :title, :subtitle, :eyebrow, :content_json, 1, :sort_order, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':page_id' => $pageId,
        ':section_key' => $sectionKey,
        ':section_type' => (string)$template['section_type'],
        ':title' => (string)$template['title'],
        ':subtitle' => (string)$template['subtitle'],
        ':eyebrow' => (string)$template['eyebrow'],
        ':content_json' => site_builder_json_encode((array)$template['content_json']),
        ':sort_order' => site_builder_next_sort_order($pageId),
    ]);

    $sectionId = (int)db()->lastInsertId();
    audit_log('cms.builder_section_added', ['page_id' => $pageId, 'section_id' => $sectionId, 'template' => $templateKey], 'admin', null, $adminId);

    return $sectionId;
}

function site_builder_duplicate_section(int $sectionId, int $adminId): int
{
    $section = site_editor_admin_section_by_id($sectionId);
    if ($section === null) {
        throw new InvalidArgumentException('Section was not found.');
    }

    site_builder_revision_snapshot_section($sectionId, 'section_duplicate', 'Before section duplicate');

    $newKey = site_builder_unique_section_key((int)$section['page_id'], (string)$section['section_key'] . '_copy');
    $stmt = db()->prepare(
        'INSERT INTO site_sections
         (page_id, section_key, section_type, title, subtitle, eyebrow, body, highlight_text, image_path, background_image,
          button_primary_text, button_primary_url, button_secondary_text, button_secondary_url, content_json, is_enabled, sort_order, created_at, updated_at)
         VALUES
         (:page_id, :section_key, :section_type, :title, :subtitle, :eyebrow, :body, :highlight_text, :image_path, :background_image,
          :button_primary_text, :button_primary_url, :button_secondary_text, :button_secondary_url, :content_json, :is_enabled, :sort_order, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $stmt->execute([
        ':page_id' => (int)$section['page_id'],
        ':section_key' => $newKey,
        ':section_type' => (string)$section['section_type'],
        ':title' => trim((string)($section['title'] ?? '')) !== '' ? (string)$section['title'] . ' Copy' : 'Section Copy',
        ':subtitle' => $section['subtitle'] ?? null,
        ':eyebrow' => $section['eyebrow'] ?? null,
        ':body' => $section['body'] ?? null,
        ':highlight_text' => $section['highlight_text'] ?? null,
        ':image_path' => $section['image_path'] ?? null,
        ':background_image' => $section['background_image'] ?? null,
        ':button_primary_text' => $section['button_primary_text'] ?? null,
        ':button_primary_url' => $section['button_primary_url'] ?? null,
        ':button_secondary_text' => $section['button_secondary_text'] ?? null,
        ':button_secondary_url' => $section['button_secondary_url'] ?? null,
        ':content_json' => $section['content_json'] ?? null,
        ':is_enabled' => 1,
        ':sort_order' => site_builder_next_sort_order((int)$section['page_id']),
    ]);

    $newId = (int)db()->lastInsertId();
    audit_log('cms.builder_section_duplicated', ['source_section_id' => $sectionId, 'section_id' => $newId], 'admin', null, $adminId);

    return $newId;
}

function site_builder_toggle_section(int $sectionId, bool $enabled, int $adminId): void
{
    site_builder_revision_snapshot_section($sectionId, $enabled ? 'section_enable' : 'section_disable', $enabled ? 'Before section enable' : 'Before section disable');

    $stmt = db()->prepare('UPDATE site_sections SET is_enabled = :enabled, updated_at = UTC_TIMESTAMP() WHERE id = :id');
    $stmt->execute([':enabled' => $enabled ? 1 : 0, ':id' => $sectionId]);
    audit_log('cms.builder_section_toggled', ['section_id' => $sectionId, 'enabled' => $enabled], 'admin', null, $adminId);
}

function site_builder_reorder_sections(int $pageId, array $orderedIds, int $adminId): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $orderedIds), static fn (int $id): bool => $id > 0)));
    if ($ids === []) {
        return ['No section order was submitted.'];
    }

    $validStmt = db()->prepare('SELECT id FROM site_sections WHERE page_id = :page_id');
    $validStmt->execute([':page_id' => $pageId]);
    $validIds = array_map('intval', array_column($validStmt->fetchAll(), 'id'));
    sort($validIds);
    $submitted = $ids;
    sort($submitted);
    if ($validIds !== $submitted) {
        return ['Section order did not match the page section list. Refresh and try again.'];
    }

    site_builder_revision_snapshot_page_order($pageId, 'section_reorder', 'Before section reorder');

    $stmt = db()->prepare('UPDATE site_sections SET sort_order = :sort_order, updated_at = UTC_TIMESTAMP() WHERE id = :id AND page_id = :page_id');
    $sort = 10;
    foreach ($ids as $id) {
        $stmt->execute([':sort_order' => $sort, ':id' => $id, ':page_id' => $pageId]);
        $sort += 10;
    }

    audit_log('cms.builder_sections_reordered', ['page_id' => $pageId, 'section_count' => count($ids)], 'admin', null, $adminId);

    return [];
}

function site_builder_structured_data_from_post(array $input, string $sectionType): array
{
    if (function_exists('block_library_structured_data_from_post')) {
        $advanced = block_library_structured_data_from_post($input, $sectionType);
        if ($advanced !== []) {
            return $advanced;
        }
    }

    if ($sectionType === 'cards') {
        if (isset($input['pricing_cards']) && is_array($input['pricing_cards'])) {
            return ['cards' => site_builder_pricing_cards_from_post($input)];
        }

        if (isset($input['cards']) && is_array($input['cards'])) {
            return site_builder_cards_from_post($input);
        }
    }

    return match ($sectionType) {
        'feature_grid', 'docs_blocks', 'contact_cards' => site_builder_cards_from_post($input),
        'stats_strip' => ['stats' => site_builder_repeater_rows($input, 'stats', ['icon', 'value', 'label', 'description'])],
        'pricing_cards' => ['cards' => site_builder_pricing_cards_from_post($input)],
        'faq' => ['items' => site_builder_repeater_rows($input, 'faq', ['question', 'answer'])],
        'timeline' => ['items' => site_builder_repeater_rows($input, 'timeline', ['icon', 'step', 'title', 'body'])],
        'comparison_table' => site_builder_table_from_post($input),
        'dashboard_mockup' => ['panels' => site_builder_repeater_rows($input, 'panels', ['label', 'value', 'description'])],
        default => [],
    };
}

function site_builder_cards_from_post(array $input): array
{
    $rows = site_builder_repeater_rows($input, 'cards', ['icon', 'title', 'body', 'link_text', 'link_url']);

    return ['cards' => $rows, 'features' => $rows, 'blocks' => array_map(static function (array $row): array {
        return ['title' => $row['title'] ?? '', 'text' => $row['body'] ?? ''];
    }, $rows)];
}

function site_builder_pricing_cards_from_post(array $input): array
{
    $cards = site_builder_repeater_rows($input, 'pricing_cards', ['name', 'subtitle', 'price', 'billing_note', 'badge', 'features', 'button_text', 'button_url']);

    return array_map(static function (array $card): array {
        $features = preg_split('/\r\n|\r|\n/', (string)($card['features'] ?? '')) ?: [];
        $features = array_values(array_filter(array_map('trim', $features), static fn (string $line): bool => $line !== ''));

        return [
            'label' => $card['name'] ?? '',
            'name' => $card['name'] ?? '',
            'subtitle' => $card['subtitle'] ?? '',
            'price' => $card['price'] ?? '',
            'note' => $card['billing_note'] ?? '',
            'billing_note' => $card['billing_note'] ?? '',
            'badge' => $card['badge'] ?? '',
            'features' => $features,
            'cta' => [
                'label' => $card['button_text'] ?? 'Start',
                'href' => $card['button_url'] ?? '/contact.php',
                'variant' => 'primary',
            ],
            'button_text' => $card['button_text'] ?? '',
            'button_url' => $card['button_url'] ?? '',
            'featured' => trim((string)($card['badge'] ?? '')) !== '',
        ];
    }, $cards);
}

function site_builder_table_from_post(array $input): array
{
    $columnsText = trim((string)($input['table_columns'] ?? ''));
    $rowsText = trim((string)($input['table_rows'] ?? ''));
    $columns = $columnsText !== '' ? array_map('trim', explode('|', $columnsText)) : [];
    $rows = [];

    foreach (preg_split('/\r\n|\r|\n/', $rowsText) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $rows[] = array_map('trim', explode('|', $line));
    }

    $table = ['columns' => $columns, 'rows' => $rows];
    $highlightedColumn = trim((string)($input['table_highlighted_column'] ?? ''));
    if ($highlightedColumn !== '') {
        $table['highlighted_column'] = substr($highlightedColumn, 0, 120);
    }

    return $table;
}

function site_builder_repeater_rows(array $input, string $group, array $fields): array
{
    $groupInput = $input[$group] ?? [];
    if (!is_array($groupInput)) {
        return [];
    }

    $maxRows = 30;
    $rows = [];
    foreach (array_slice($groupInput, 0, $maxRows) as $row) {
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
            $clean[$field] = $field === 'link_url' || $field === 'button_url'
                ? site_builder_validate_public_url($value)
                : $value;
        }

        if ($hasValue) {
            $rows[] = $clean;
        }
    }

    return $rows;
}

function site_builder_validate_public_url(string $url): string
{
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

function site_builder_json_encode(array $value): ?string
{
    if ($value === []) {
        return null;
    }

    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function site_builder_content_json_for_section(array $section, array $input): array
{
    $sectionType = (string)($section['section_type'] ?? '');
    $advancedJson = trim((string)($input['content_json'] ?? ''));
    $urlErrors = site_builder_validate_structured_urls($input);
    if ($urlErrors !== []) {
        return [$urlErrors, null];
    }

    $structured = site_builder_structured_data_from_post($input, $sectionType);

    if ($structured !== []) {
        return [[], site_builder_json_encode($structured)];
    }

    if ($advancedJson === '') {
        return [[], null];
    }

    try {
        json_decode($advancedJson, true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        return [['Content JSON must be valid JSON.'], null];
    }

    return [[], $advancedJson];
}

function site_builder_validate_structured_urls(array $input): array
{
    $errors = [];
    if (function_exists('block_library_validate_structured_urls')) {
        $errors = array_merge($errors, block_library_validate_structured_urls($input));
        if ($errors !== []) {
            return $errors;
        }
    }

    foreach (['cards', 'pricing_cards'] as $group) {
        if (!isset($input[$group]) || !is_array($input[$group])) {
            continue;
        }

        foreach ($input[$group] as $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach (['link_url', 'button_url'] as $field) {
                $value = trim((string)($row[$field] ?? ''));
                if ($value !== '' && site_builder_validate_public_url($value) === '') {
                    $errors[] = 'Structured block URLs must be safe relative, anchor, mailto, tel, or HTTP(S) URLs.';
                    return $errors;
                }
            }
        }
    }

    return $errors;
}

function site_builder_items_for_section(array $section): array
{
    $json = cms_decode_content_json($section, []);
    if (!is_array($json)) {
        return [];
    }

    return $json;
}

function site_builder_revision_snapshot_section(int $sectionId, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (function_exists('cms_revision_snapshot_section')) {
        cms_revision_snapshot_section($sectionId, $actionType, $label);
    }
}

function site_builder_revision_snapshot_page_order(int $pageId, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (!function_exists('cms_create_revision') || !function_exists('cms_revision_page_by_id')) {
        return;
    }

    $page = cms_revision_page_by_id($pageId);
    if (!is_array($page)) {
        return;
    }

    cms_create_revision(
        'page_order',
        $pageId,
        (string)$page['slug'],
        (string)$page['slug'],
        $actionType,
        ['page' => $page, 'sections' => site_editor_admin_sections_for_page($pageId)],
        $label
    );
}
