<?php
declare(strict_types=1);

function cms_allowed_page_slugs(): array
{
    return ['home', 'product', 'pricing', 'pilot_review', 'docs', 'contact', 'login', 'register', 'dashboard'];
}

function cms_tables_available(): bool
{
    if (defined('SITE_EDITOR_DISABLE_DB') && SITE_EDITOR_DISABLE_DB === true) {
        return false;
    }

    static $available = null;
    if ($available !== null) {
        return $available;
    }

    try {
        $stmt = db()->query(
            "SELECT table_name
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name IN ('site_pages', 'site_sections', 'site_theme_settings', 'media_assets')"
        );
        $available = count($stmt->fetchAll()) === 4;
    } catch (Throwable $exception) {
        error_log('CMS table check failed: ' . $exception->getMessage());
        $available = false;
    }

    return $available;
}

function cms_get_page_by_slug(string $slug): ?array
{
    $slug = cms_normalize_page_slug($slug);
    if ($slug === '' || !cms_tables_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT * FROM site_pages WHERE slug = :slug AND is_published = 1 LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $page = $stmt->fetch();

        return is_array($page) ? $page : null;
    } catch (Throwable $exception) {
        error_log('CMS page load failed: ' . $exception->getMessage());
        return null;
    }
}

function cms_get_sections_for_page(string $slug): array
{
    $slug = cms_normalize_page_slug($slug);
    if ($slug === '' || !cms_tables_available()) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT s.*
             FROM site_sections s
             INNER JOIN site_pages p ON p.id = s.page_id
             WHERE p.slug = :slug
               AND p.is_published = 1
               AND s.is_enabled = 1
             ORDER BY s.sort_order ASC, s.id ASC'
        );
        $stmt->execute([':slug' => $slug]);

        return $stmt->fetchAll();
    } catch (Throwable $exception) {
        error_log('CMS sections load failed: ' . $exception->getMessage());
        return [];
    }
}

function cms_get_section(string $slug, string $sectionKey): ?array
{
    $slug = cms_normalize_page_slug($slug);
    $sectionKey = cms_normalize_key($sectionKey, 120);
    if ($slug === '' || $sectionKey === '' || !cms_tables_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT s.*
             FROM site_sections s
             INNER JOIN site_pages p ON p.id = s.page_id
             WHERE p.slug = :slug
               AND p.is_published = 1
               AND s.section_key = :section_key
               AND s.is_enabled = 1
             LIMIT 1'
        );
        $stmt->execute([':slug' => $slug, ':section_key' => $sectionKey]);
        $section = $stmt->fetch();

        return is_array($section) ? $section : null;
    } catch (Throwable $exception) {
        error_log('CMS section load failed: ' . $exception->getMessage());
        return null;
    }
}

function cms_get_first_section_by_type(string $slug, string $sectionType): ?array
{
    $slug = cms_normalize_page_slug($slug);
    $sectionType = cms_normalize_key($sectionType, 80);
    if ($slug === '' || $sectionType === '' || !cms_tables_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT s.*
             FROM site_sections s
             INNER JOIN site_pages p ON p.id = s.page_id
             WHERE p.slug = :slug
               AND p.is_published = 1
               AND s.section_type = :section_type
               AND s.is_enabled = 1
             ORDER BY s.sort_order ASC, s.id ASC
             LIMIT 1'
        );
        $stmt->execute([':slug' => $slug, ':section_type' => $sectionType]);
        $section = $stmt->fetch();

        return is_array($section) ? $section : null;
    } catch (Throwable $exception) {
        error_log('CMS typed section load failed: ' . $exception->getMessage());
        return null;
    }
}

function cms_section_value(?array $section, string $key, mixed $fallback): mixed
{
    if ($section === null || !array_key_exists($key, $section)) {
        return $fallback;
    }

    $value = $section[$key];
    if ($value === null) {
        return $fallback;
    }

    if (is_string($value) && trim($value) === '') {
        return $fallback;
    }

    return $value;
}

function cms_decode_content_json(?array $section, mixed $fallback = []): mixed
{
    if ($section === null || trim((string)($section['content_json'] ?? '')) === '') {
        return $fallback;
    }

    try {
        $decoded = json_decode((string)$section['content_json'], true, 512, JSON_THROW_ON_ERROR);

        return $decoded !== null ? $decoded : $fallback;
    } catch (Throwable) {
        return $fallback;
    }
}

function cms_public_page_context(string $slug, array $fallbackContent): array
{
    return [
        'slug' => cms_normalize_page_slug($slug),
        'page' => cms_get_page_by_slug($slug),
        'sections' => cms_get_sections_for_page($slug),
        'fallback' => $fallbackContent,
    ];
}

function site_editor_public_content(array $fallback): array
{
    if (!cms_tables_available()) {
        return $fallback;
    }

    $content = $fallback;
    $homeHero = cms_get_section('home', 'hero');
    if ($homeHero !== null) {
        $homeJson = cms_decode_content_json($homeHero, []);
        $content['hero']['eyebrow'] = (string)cms_section_value($homeHero, 'eyebrow', $content['hero']['eyebrow'] ?? '');
        $headline = (string)cms_section_value($homeHero, 'title', $content['hero']['headline'] ?? '');
        if ($headline !== '') {
            $content['hero']['headline'] = $headline;
            $content['hero']['headline_lines'] = site_editor_headline_lines($headline, $content['hero']['headline_lines'] ?? []);
        }
        $content['hero']['subtitle'] = (string)cms_section_value($homeHero, 'subtitle', $content['hero']['subtitle'] ?? '');
        $content['hero']['ctas'] = site_editor_section_buttons($homeHero, $content['hero']['ctas'] ?? []);
        if (is_array($homeJson) && isset($homeJson['signals']) && is_array($homeJson['signals'])) {
            $content['hero']['signals'] = $homeJson['signals'];
        }
    }

    $productHero = cms_get_section('product', 'hero');
    if ($productHero !== null) {
        $content['product']['eyebrow'] = (string)cms_section_value($productHero, 'eyebrow', $content['product']['eyebrow'] ?? '');
        $content['product']['headline'] = (string)cms_section_value($productHero, 'title', $content['product']['headline'] ?? '');
        $content['product']['subtitle'] = (string)cms_section_value($productHero, 'subtitle', $content['product']['subtitle'] ?? '');
        $content['product']['ctas'] = site_editor_section_buttons($productHero, $content['product']['ctas'] ?? []);
    }

    $productFeatures = cms_get_section('product', 'features') ?? cms_get_first_section_by_type('product', 'feature_grid') ?? cms_get_first_section_by_type('product', 'security_feature_grid');
    $featureJson = cms_decode_content_json($productFeatures, null);
    if (is_array($featureJson)) {
        $features = site_editor_first_json_list($featureJson, ['features', 'cards', 'items']);
        if ($features !== []) {
            $content['product']['features'] = site_editor_cards_to_features($features);
        }
    }

    $pricingHero = cms_get_section('pricing', 'hero');
    if ($pricingHero !== null) {
        $content['pricing']['eyebrow'] = (string)cms_section_value($pricingHero, 'eyebrow', $content['pricing']['eyebrow'] ?? '');
        $content['pricing']['headline'] = (string)cms_section_value($pricingHero, 'title', $content['pricing']['headline'] ?? '');
        $content['pricing']['subtitle'] = (string)cms_section_value($pricingHero, 'subtitle', $content['pricing']['subtitle'] ?? '');
    }

    $pricingCards = cms_get_section('pricing', 'cards') ?? cms_get_first_section_by_type('pricing', 'pricing_cards') ?? cms_get_first_section_by_type('pricing', 'pricing_matrix');
    $pricingJson = cms_decode_content_json($pricingCards, null);
    if (is_array($pricingJson)) {
        $cards = site_editor_first_json_list($pricingJson, ['cards', 'pricing_cards', 'items']);
        if ($cards !== []) {
            $content['pricing']['cards'] = site_editor_pricing_cards_for_public($cards);
        }
    }

    $pilotHero = cms_get_section('pilot_review', 'hero');
    if ($pilotHero !== null) {
        $content['pilot_offer']['title'] = (string)cms_section_value($pilotHero, 'title', $content['pilot_offer']['title'] ?? '');
        $content['pilot_offer']['description'] = (string)cms_section_value($pilotHero, 'subtitle', $content['pilot_offer']['description'] ?? '');
        $content['pilot_offer']['ctas'] = site_editor_section_buttons($pilotHero, $content['pilot_offer']['ctas'] ?? []);
    }

    $pilotDetails = cms_get_section('pilot_review', 'details');
    $pilotJson = cms_decode_content_json($pilotDetails, null);
    if (is_array($pilotJson)) {
        foreach (['includes', 'scope'] as $key) {
            if (isset($pilotJson[$key]) && is_array($pilotJson[$key])) {
                $content['pilot_offer'][$key] = $pilotJson[$key];
            }
        }
        foreach (['price', 'price_note'] as $key) {
            if (isset($pilotJson[$key]) && is_string($pilotJson[$key])) {
                $content['pilot_offer'][$key] = $pilotJson[$key];
            }
        }
    }

    $docsHero = cms_get_section('docs', 'hero');
    if ($docsHero !== null) {
        $content['docs']['eyebrow'] = (string)cms_section_value($docsHero, 'eyebrow', $content['docs']['eyebrow'] ?? '');
        $content['docs']['headline'] = (string)cms_section_value($docsHero, 'title', $content['docs']['headline'] ?? '');
        $content['docs']['subtitle'] = (string)cms_section_value($docsHero, 'subtitle', $content['docs']['subtitle'] ?? '');
    }

    $docsBlocks = cms_get_section('docs', 'blocks') ?? cms_get_first_section_by_type('docs', 'docs_blocks') ?? cms_get_first_section_by_type('docs', 'docs_resource_grid');
    $docsJson = cms_decode_content_json($docsBlocks, null);
    if (is_array($docsJson)) {
        $blocks = site_editor_first_json_list($docsJson, ['blocks', 'cards', 'items']);
        if ($blocks !== []) {
            $content['docs']['blocks'] = site_editor_cards_to_blocks($blocks);
        }
        if (isset($docsJson['categories']) && is_array($docsJson['categories'])) {
            $content['docs']['categories'] = $docsJson['categories'];
        }
    }

    $contactHero = cms_get_section('contact', 'hero');
    if ($contactHero !== null) {
        $contactJson = cms_decode_content_json($contactHero, []);
        $content['contact']['eyebrow'] = (string)cms_section_value($contactHero, 'eyebrow', $content['contact']['eyebrow'] ?? '');
        $content['contact']['headline'] = (string)cms_section_value($contactHero, 'title', $content['contact']['headline'] ?? '');
        $content['contact']['subtitle'] = (string)cms_section_value($contactHero, 'subtitle', $content['contact']['subtitle'] ?? '');
        $content['contact']['sidebar_title'] = (string)cms_section_value($contactHero, 'highlight_text', $content['contact']['sidebar_title'] ?? '');
        $content['contact']['sidebar_text'] = (string)cms_section_value($contactHero, 'body', $content['contact']['sidebar_text'] ?? '');
        if (is_array($contactJson) && isset($contactJson['signals']) && is_array($contactJson['signals'])) {
            $content['contact']['signals'] = $contactJson['signals'];
        }
    }

    return $content;
}

function site_editor_first_json_list(array $json, array $keys): array
{
    foreach ($keys as $key) {
        if (isset($json[$key]) && is_array($json[$key])) {
            return $json[$key];
        }
    }

    return [];
}

function site_editor_cards_to_features(array $cards): array
{
    $features = [];
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }
        $features[] = [
            'title' => (string)($card['title'] ?? ''),
            'text' => (string)($card['text'] ?? $card['body'] ?? $card['description'] ?? ''),
        ];
    }

    return $features;
}

function site_editor_cards_to_blocks(array $cards): array
{
    $blocks = [];
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }
        $blocks[] = [
            'title' => (string)($card['title'] ?? ''),
            'text' => (string)($card['text'] ?? $card['body'] ?? $card['description'] ?? ''),
        ];
    }

    return $blocks;
}

function site_editor_pricing_cards_for_public(array $cards): array
{
    $publicCards = [];
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }
        $publicCards[] = [
            'label' => (string)($card['label'] ?? $card['name'] ?? ''),
            'price' => (string)($card['price'] ?? ''),
            'note' => (string)($card['note'] ?? $card['billing_note'] ?? $card['subtitle'] ?? ''),
            'features' => is_array($card['features'] ?? null) ? $card['features'] : [],
            'featured' => !empty($card['featured']) || trim((string)($card['badge'] ?? '')) !== '',
            'cta' => is_array($card['cta'] ?? null)
                ? $card['cta']
                : ['label' => (string)($card['button_text'] ?? 'Start Pilot Review'), 'href' => (string)($card['button_url'] ?? '/pilot-review.php'), 'variant' => 'primary'],
        ];
    }

    return $publicCards;
}

function site_editor_public_theme(array $fallback): array
{
    if (!cms_tables_available()) {
        return $fallback;
    }

    try {
        $settings = site_editor_theme_settings();
    } catch (Throwable) {
        return $fallback;
    }

    $theme = $fallback;
    $map = [
        'body_class' => ['body_class'],
        'glow_class' => ['glow_class'],
        'primary_color' => ['colors', 'primary'],
        'secondary_color' => ['colors', 'secondary'],
        'accent_color' => ['colors', 'accent'],
        'background_color' => ['colors', 'background'],
        'card_background' => ['colors', 'card_background'],
        'text_color' => ['colors', 'text'],
        'muted_text_color' => ['colors', 'muted_text'],
        'border_color' => ['colors', 'border'],
    ];

    foreach ($map as $settingKey => $path) {
        if (!isset($settings[$settingKey]) || trim((string)$settings[$settingKey]) === '') {
            continue;
        }

        if (count($path) === 1) {
            $theme[$path[0]] = (string)$settings[$settingKey];
        } else {
            $theme[$path[0]][$path[1]] = (string)$settings[$settingKey];
        }
    }

    return $theme;
}

function site_editor_section_buttons(array $section, array $fallback): array
{
    $buttons = [];
    $primaryText = trim((string)($section['button_primary_text'] ?? ''));
    $primaryUrl = trim((string)($section['button_primary_url'] ?? ''));
    $secondaryText = trim((string)($section['button_secondary_text'] ?? ''));
    $secondaryUrl = trim((string)($section['button_secondary_url'] ?? ''));

    if ($primaryText !== '' && $primaryUrl !== '') {
        $buttons[] = ['label' => $primaryText, 'href' => $primaryUrl, 'variant' => 'primary'];
    }

    if ($secondaryText !== '' && $secondaryUrl !== '') {
        $buttons[] = ['label' => $secondaryText, 'href' => $secondaryUrl, 'variant' => 'secondary'];
    }

    return $buttons !== [] ? $buttons : $fallback;
}

function site_editor_headline_lines(string $headline, array $fallback): array
{
    $headline = trim($headline);
    if ($headline === '') {
        return $fallback;
    }

    if (str_contains($headline, "\n")) {
        return array_values(array_filter(array_map('trim', explode("\n", $headline)), static fn (string $line): bool => $line !== ''));
    }

    $parts = preg_split('/(?<=\.)\s+/', $headline, 2);
    if (is_array($parts) && count($parts) === 2) {
        return [trim($parts[0]), trim($parts[1])];
    }

    return [$headline];
}

function site_editor_admin_pages(): array
{
    if (!cms_tables_available()) {
        return [];
    }

    $stmt = db()->query('SELECT * FROM site_pages ORDER BY sort_order ASC, id ASC');

    return $stmt->fetchAll();
}

function site_editor_admin_page_by_slug(string $slug): ?array
{
    $slug = cms_normalize_page_slug($slug);
    if ($slug === '' || !cms_tables_available()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM site_pages WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $page = $stmt->fetch();

    return is_array($page) ? $page : null;
}

function site_editor_admin_sections_for_page(int $pageId): array
{
    if (!cms_tables_available()) {
        return [];
    }

    $stmt = db()->prepare('SELECT * FROM site_sections WHERE page_id = :page_id ORDER BY sort_order ASC, id ASC');
    $stmt->execute([':page_id' => $pageId]);

    return $stmt->fetchAll();
}

function site_editor_admin_section_by_id(int $id): ?array
{
    if ($id <= 0 || !cms_tables_available()) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT s.*, p.slug AS page_slug, p.title AS page_title
         FROM site_sections s
         INNER JOIN site_pages p ON p.id = s.page_id
         WHERE s.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $section = $stmt->fetch();

    return is_array($section) ? $section : null;
}

function site_editor_update_page(int $pageId, array $input, int $adminId): array
{
    $title = trim((string)($input['title'] ?? ''));
    $metaTitle = trim((string)($input['meta_title'] ?? ''));
    $metaDescription = trim((string)($input['meta_description'] ?? ''));
    $isPublished = isset($input['is_published']) ? 1 : 0;
    $sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
    $errors = [];

    if ($title === '') {
        $errors[] = 'Page title is required.';
    }

    if ($sortOrder === false) {
        $errors[] = 'Sort order must be an integer.';
    }

    if ($errors !== []) {
        return $errors;
    }

    site_editor_revision_snapshot_page($pageId, 'page_update', 'Before page metadata update');

    $stmt = db()->prepare(
        'UPDATE site_pages
         SET title = :title,
             meta_title = :meta_title,
             meta_description = :meta_description,
             is_published = :is_published,
             sort_order = :sort_order,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':title' => $title,
        ':meta_title' => $metaTitle !== '' ? $metaTitle : null,
        ':meta_description' => $metaDescription !== '' ? $metaDescription : null,
        ':is_published' => $isPublished,
        ':sort_order' => (int)$sortOrder,
        ':id' => $pageId,
    ]);

    audit_log('cms.page_updated', ['page_id' => $pageId], 'admin', null, $adminId);

    return [];
}

function site_editor_update_section_list_item(int $sectionId, array $input, int $adminId): array
{
    $sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
    if ($sortOrder === false) {
        return ['Sort order must be an integer.'];
    }

    site_editor_revision_snapshot_section($sectionId, 'section_list_update', 'Before section list update');

    $stmt = db()->prepare(
        'UPDATE site_sections
         SET is_enabled = :is_enabled,
             sort_order = :sort_order,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $stmt->execute([
        ':is_enabled' => isset($input['is_enabled']) ? 1 : 0,
        ':sort_order' => (int)$sortOrder,
        ':id' => $sectionId,
    ]);

    audit_log('cms.section_status_updated', ['section_id' => $sectionId], 'admin', null, $adminId);

    return [];
}

function site_editor_validate_section_input(array $input): array
{
    $errors = [];
    $json = trim((string)($input['content_json'] ?? ''));
    if ($json !== '') {
        try {
            json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            $errors[] = 'Content JSON must be valid JSON.';
        }
    }

    $imagePath = site_editor_normalize_public_media_path((string)($input['image_path'] ?? ''));
    $backgroundImage = site_editor_normalize_public_media_path((string)($input['background_image'] ?? ''));

    if (trim((string)($input['image_path'] ?? '')) !== '' && $imagePath === '') {
        $errors[] = 'Image path must be a relative public image path under /uploads/ or /assets/.';
    }

    if (trim((string)($input['background_image'] ?? '')) !== '' && $backgroundImage === '') {
        $errors[] = 'Background image path must be a relative public image path under /uploads/ or /assets/.';
    }

    $sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
    if ($sortOrder === false) {
        $errors[] = 'Sort order must be an integer.';
    }

    foreach (['button_primary_url', 'button_secondary_url'] as $buttonUrlField) {
        $url = trim((string)($input[$buttonUrlField] ?? ''));
        if ($url !== '' && !site_editor_is_safe_public_url($url)) {
            $errors[] = ucfirst(str_replace('_', ' ', $buttonUrlField)) . ' must be a safe relative or HTTP(S) URL.';
        }
    }

    return [
        $errors,
        [
            'eyebrow' => site_editor_trim_nullable($input['eyebrow'] ?? '', 255),
            'title' => site_editor_trim_nullable($input['title'] ?? '', 255),
            'subtitle' => site_editor_trim_nullable($input['subtitle'] ?? ''),
            'body' => site_editor_trim_nullable($input['body'] ?? ''),
            'highlight_text' => site_editor_trim_nullable($input['highlight_text'] ?? '', 255),
            'image_path' => $imagePath !== '' ? $imagePath : null,
            'background_image' => $backgroundImage !== '' ? $backgroundImage : null,
            'button_primary_text' => site_editor_trim_nullable($input['button_primary_text'] ?? '', 255),
            'button_primary_url' => site_editor_trim_nullable(site_editor_safe_public_url((string)($input['button_primary_url'] ?? '')), 500),
            'button_secondary_text' => site_editor_trim_nullable($input['button_secondary_text'] ?? '', 255),
            'button_secondary_url' => site_editor_trim_nullable(site_editor_safe_public_url((string)($input['button_secondary_url'] ?? '')), 500),
            'content_json' => $json !== '' ? $json : null,
            'is_enabled' => isset($input['is_enabled']) ? 1 : 0,
            'sort_order' => (int)($sortOrder === false ? 0 : $sortOrder),
        ],
    ];
}

function site_editor_update_section(int $sectionId, array $data, int $adminId): void
{
    site_editor_revision_snapshot_section($sectionId, 'section_update', 'Before section update');

    $stmt = db()->prepare(
        'UPDATE site_sections
         SET eyebrow = :eyebrow,
             title = :title,
             subtitle = :subtitle,
             body = :body,
             highlight_text = :highlight_text,
             image_path = :image_path,
             background_image = :background_image,
             button_primary_text = :button_primary_text,
             button_primary_url = :button_primary_url,
             button_secondary_text = :button_secondary_text,
             button_secondary_url = :button_secondary_url,
             content_json = :content_json,
             is_enabled = :is_enabled,
             sort_order = :sort_order,
             updated_at = UTC_TIMESTAMP()
         WHERE id = :id'
    );
    $data['id'] = $sectionId;
    $stmt->execute([
        ':eyebrow' => $data['eyebrow'],
        ':title' => $data['title'],
        ':subtitle' => $data['subtitle'],
        ':body' => $data['body'],
        ':highlight_text' => $data['highlight_text'],
        ':image_path' => $data['image_path'],
        ':background_image' => $data['background_image'],
        ':button_primary_text' => $data['button_primary_text'],
        ':button_primary_url' => $data['button_primary_url'],
        ':button_secondary_text' => $data['button_secondary_text'],
        ':button_secondary_url' => $data['button_secondary_url'],
        ':content_json' => $data['content_json'],
        ':is_enabled' => $data['is_enabled'],
        ':sort_order' => $data['sort_order'],
        ':id' => $sectionId,
    ]);

    audit_log('cms.section_updated', ['section_id' => $sectionId], 'admin', null, $adminId);
}

function site_editor_theme_settings(): array
{
    if (!cms_tables_available()) {
        return [];
    }

    $stmt = db()->query('SELECT setting_key, setting_value FROM site_theme_settings ORDER BY setting_key ASC');
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[(string)$row['setting_key']] = (string)($row['setting_value'] ?? '');
    }

    return $settings;
}

function site_editor_update_theme_settings(array $input, int $adminId): void
{
    $allowed = site_editor_default_theme_settings();
    site_editor_revision_snapshot_theme_group('legacy_theme', site_editor_theme_settings(), 'legacy_theme_update', 'Before legacy theme settings update');
    $stmt = db()->prepare(
        'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
         VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
    );

    foreach ($allowed as $key => $fallback) {
        $value = trim((string)($input[$key] ?? $fallback));
        $stmt->execute([':setting_key' => $key, ':setting_value' => $value !== '' ? $value : null]);
    }

    audit_log('cms.theme_updated', ['settings' => array_keys($allowed)], 'admin', null, $adminId);
}

function site_editor_revision_snapshot_section(int $sectionId, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (function_exists('cms_revision_snapshot_section')) {
        cms_revision_snapshot_section($sectionId, $actionType, $label);
    }
}

function site_editor_revision_snapshot_page(int $pageId, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (function_exists('cms_revision_snapshot_page')) {
        cms_revision_snapshot_page($pageId, $actionType, $label);
    }
}

function site_editor_revision_snapshot_theme_group(string $group, array $settings, string $actionType, string $label): void
{
    if (!is_file(__DIR__ . '/site_revisions.php')) {
        return;
    }

    require_once __DIR__ . '/site_revisions.php';
    if (function_exists('cms_revision_snapshot_theme_group')) {
        cms_revision_snapshot_theme_group($group, $settings, $actionType, $label);
    }
}

function site_editor_seed_content(bool $updateExisting = false): array
{
    if (!cms_tables_available()) {
        throw new RuntimeException('CMS tables are missing. Import database/phase_cms1_schema.sql first.');
    }

    $content = require __DIR__ . '/site_content.php';
    $theme = require __DIR__ . '/theme.php';

    $pageCount = site_editor_seed_pages($updateExisting);
    $sectionCount = site_editor_seed_sections(is_array($content) ? $content : [], $updateExisting);
    $themeCount = site_editor_seed_theme_defaults(is_array($theme) ? $theme : [], $updateExisting);

    return ['pages' => $pageCount, 'sections' => $sectionCount, 'theme_settings' => $themeCount];
}

function site_editor_seed_pages(bool $updateExisting): int
{
    $pages = [
        ['home', 'Home', 'SentinelHunter', 'License-backed security scanner and pilot review product.', 1],
        ['product', 'Product', 'SentinelHunter Product', 'SentinelHunter scanner, review workflow, and license portal capabilities.', 2],
        ['pricing', 'Pricing', 'SentinelHunter Pricing', 'Pilot security review pricing and manual-review plans.', 3],
        ['pilot_review', 'Pilot Review', 'SentinelHunter Pilot Security Review', 'Authorized one-target pilot review intake and scope.', 4],
        ['docs', 'Docs', 'SentinelHunter Docs', 'Setup, license, CLI, API, and pilot review documentation.', 5],
        ['contact', 'Contact', 'Contact SentinelHunter', 'Contact SentinelHunter for pilot review and license portal support.', 6],
        ['login', 'Login', 'SentinelHunter Login', 'Secure customer login.', 7],
        ['register', 'Register', 'SentinelHunter Register', 'Create a SentinelHunter customer account.', 8],
        ['dashboard', 'Dashboard', 'SentinelHunter Dashboard', 'Customer dashboard for pilot requests and manual-review orders.', 9],
    ];

    $count = 0;
    foreach ($pages as [$slug, $title, $metaTitle, $metaDescription, $sortOrder]) {
        $existing = site_editor_admin_page_by_slug($slug);
        if ($existing !== null && !$updateExisting) {
            continue;
        }

        if ($existing === null) {
            $stmt = db()->prepare(
                'INSERT INTO site_pages (slug, title, meta_title, meta_description, is_published, sort_order, created_at, updated_at)
                 VALUES (:slug, :title, :meta_title, :meta_description, 1, :sort_order, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $stmt->execute([
                ':slug' => $slug,
                ':title' => $title,
                ':meta_title' => $metaTitle,
                ':meta_description' => $metaDescription,
                ':sort_order' => $sortOrder,
            ]);
        } else {
            $stmt = db()->prepare(
                'UPDATE site_pages
                 SET title = :title, meta_title = :meta_title, meta_description = :meta_description, sort_order = :sort_order, updated_at = UTC_TIMESTAMP()
                 WHERE slug = :slug'
            );
            $stmt->execute([
                ':slug' => $slug,
                ':title' => $title,
                ':meta_title' => $metaTitle,
                ':meta_description' => $metaDescription,
                ':sort_order' => $sortOrder,
            ]);
        }
        $count++;
    }

    return $count;
}

function site_editor_seed_sections(array $content, bool $updateExisting): int
{
    $sectionSpecs = site_editor_seed_section_specs($content);
    $count = 0;
    $pageCache = [];

    foreach ($sectionSpecs as $spec) {
        $slug = (string)$spec['page_slug'];
        if (!isset($pageCache[$slug])) {
            $pageCache[$slug] = site_editor_admin_page_by_slug($slug);
        }
        $page = $pageCache[$slug];
        if (!is_array($page)) {
            continue;
        }

        $existing = site_editor_admin_section_by_page_key((int)$page['id'], (string)$spec['section_key']);
        if ($existing !== null && !$updateExisting) {
            continue;
        }

        $params = [
            ':page_id' => (int)$page['id'],
            ':section_key' => $spec['section_key'],
            ':section_type' => $spec['section_type'],
            ':title' => $spec['title'],
            ':subtitle' => $spec['subtitle'],
            ':eyebrow' => $spec['eyebrow'],
            ':body' => $spec['body'],
            ':highlight_text' => $spec['highlight_text'],
            ':image_path' => $spec['image_path'],
            ':background_image' => $spec['background_image'],
            ':button_primary_text' => $spec['button_primary_text'],
            ':button_primary_url' => $spec['button_primary_url'],
            ':button_secondary_text' => $spec['button_secondary_text'],
            ':button_secondary_url' => $spec['button_secondary_url'],
            ':content_json' => $spec['content_json'],
            ':is_enabled' => $spec['is_enabled'],
            ':sort_order' => $spec['sort_order'],
        ];

        if ($existing === null) {
            $stmt = db()->prepare(
                'INSERT INTO site_sections
                 (page_id, section_key, section_type, title, subtitle, eyebrow, body, highlight_text, image_path, background_image,
                  button_primary_text, button_primary_url, button_secondary_text, button_secondary_url, content_json, is_enabled, sort_order, created_at, updated_at)
                 VALUES
                 (:page_id, :section_key, :section_type, :title, :subtitle, :eyebrow, :body, :highlight_text, :image_path, :background_image,
                  :button_primary_text, :button_primary_url, :button_secondary_text, :button_secondary_url, :content_json, :is_enabled, :sort_order, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $stmt->execute($params);
        } else {
            $params[':id'] = (int)$existing['id'];
            $stmt = db()->prepare(
                'UPDATE site_sections
                 SET section_type = :section_type,
                     title = :title,
                     subtitle = :subtitle,
                     eyebrow = :eyebrow,
                     body = :body,
                     highlight_text = :highlight_text,
                     image_path = :image_path,
                     background_image = :background_image,
                     button_primary_text = :button_primary_text,
                     button_primary_url = :button_primary_url,
                     button_secondary_text = :button_secondary_text,
                     button_secondary_url = :button_secondary_url,
                     content_json = :content_json,
                     is_enabled = :is_enabled,
                     sort_order = :sort_order,
                     updated_at = UTC_TIMESTAMP()
                 WHERE id = :id'
            );
            unset($params[':page_id'], $params[':section_key']);
            $stmt->execute($params);
        }
        $count++;
    }

    return $count;
}

function site_editor_seed_section_specs(array $content): array
{
    $hero = $content['hero'] ?? [];
    $product = $content['product'] ?? [];
    $pricing = $content['pricing'] ?? [];
    $pilot = $content['pilot_offer'] ?? [];
    $docs = $content['docs'] ?? [];
    $contact = $content['contact'] ?? [];

    return [
        site_editor_seed_section('home', 'hero', 'hero', $hero['headline'] ?? 'Secure. Detect. Respond.', $hero['subtitle'] ?? '', $hero['eyebrow'] ?? '', null, null, $hero['ctas'][0]['label'] ?? 'Get Started', $hero['ctas'][0]['href'] ?? '/pilot-review.php', $hero['ctas'][1]['label'] ?? 'Request a Demo', $hero['ctas'][1]['href'] ?? '/contact.php', ['signals' => $hero['signals'] ?? []], 10),
        site_editor_seed_section('product', 'hero', 'hero', $product['headline'] ?? 'One Platform. Total Visibility.', $product['subtitle'] ?? '', $product['eyebrow'] ?? '', null, null, $product['ctas'][0]['label'] ?? 'Explore Platform', $product['ctas'][0]['href'] ?? '/product.php', $product['ctas'][1]['label'] ?? 'Read Docs', $product['ctas'][1]['href'] ?? '/docs.php', [], 10),
        site_editor_seed_section('product', 'features', 'cards', 'Platform Modules', 'Editable feature card content for the product page.', 'Modules', null, null, null, null, null, null, ['features' => $product['features'] ?? []], 20),
        site_editor_seed_section('pricing', 'hero', 'hero', $pricing['headline'] ?? 'Simple Pricing. Serious Security.', $pricing['subtitle'] ?? '', $pricing['eyebrow'] ?? '', null, null, 'Start Pilot Review', '/pilot-review.php', 'Contact', '/contact.php', [], 10),
        site_editor_seed_section('pricing', 'cards', 'cards', 'Pricing Cards', 'Editable pricing cards. Checkout remains disabled.', 'Pricing', null, null, null, null, null, null, ['cards' => $pricing['cards'] ?? []], 20),
        site_editor_seed_section('pilot_review', 'hero', 'hero', $pilot['title'] ?? 'SentinelHunter Pilot Security Review', $pilot['description'] ?? '', 'Pilot Review', null, null, $pilot['ctas'][0]['label'] ?? 'Book a Pilot Review', $pilot['ctas'][0]['href'] ?? '/pilot-review.php', $pilot['ctas'][1]['label'] ?? 'Request a Demo', $pilot['ctas'][1]['href'] ?? '/contact.php', [], 10),
        site_editor_seed_section('pilot_review', 'details', 'content', $pilot['includes_title'] ?? 'Includes', $pilot['scope_title'] ?? 'Scope', 'Pilot Details', null, null, null, null, null, null, ['includes' => $pilot['includes'] ?? [], 'scope' => $pilot['scope'] ?? [], 'price' => $pilot['price'] ?? '', 'price_note' => $pilot['price_note'] ?? ''], 20),
        site_editor_seed_section('docs', 'hero', 'hero', $docs['headline'] ?? 'Documentation & Developer Guides.', $docs['subtitle'] ?? '', $docs['eyebrow'] ?? 'Documentation', null, null, 'Read Docs', '/docs.php', 'Contact', '/contact.php', [], 10),
        site_editor_seed_section('docs', 'blocks', 'cards', 'Documentation Blocks', 'Editable docs cards and categories.', 'Docs', null, null, null, null, null, null, ['categories' => $docs['categories'] ?? [], 'blocks' => $docs['blocks'] ?? []], 20),
        site_editor_seed_section('contact', 'hero', 'hero', $contact['headline'] ?? 'Talk to a Security Expert.', $contact['subtitle'] ?? '', $contact['eyebrow'] ?? 'Contact', $contact['sidebar_text'] ?? '', $contact['sidebar_title'] ?? '', 'Send Message', '/contact.php', 'Start Pilot Review', '/pilot-review.php', ['signals' => $contact['signals'] ?? []], 10),
        site_editor_seed_section('login', 'hero', 'hero', 'Welcome Back', 'Secure access to your SentinelHunter account. Protect. Monitor. Respond.', 'Customer Login', null, null, 'Sign In', '/login.php', 'Register', '/register.php', [], 10),
        site_editor_seed_section('register', 'hero', 'hero', 'Create your account.', 'Track pilot review requests, manual-review orders, and future license portal access.', 'Customer Account', null, null, 'Register', '/register.php', 'Login', '/login.php', [], 10),
        site_editor_seed_section('dashboard', 'hero', 'hero', 'Customer dashboard', 'Track pilot requests, manual-review orders, and next steps.', 'Customer Portal', null, null, 'Start Pilot Review', '/pilot-review.php', 'View Pricing', '/pricing.php', [], 10),
    ];
}

function site_editor_seed_section(
    string $pageSlug,
    string $sectionKey,
    string $sectionType,
    ?string $title,
    ?string $subtitle,
    ?string $eyebrow,
    ?string $body,
    ?string $highlightText,
    ?string $primaryText,
    ?string $primaryUrl,
    ?string $secondaryText,
    ?string $secondaryUrl,
    array $contentJson,
    int $sortOrder
): array {
    return [
        'page_slug' => $pageSlug,
        'section_key' => $sectionKey,
        'section_type' => $sectionType,
        'title' => $title,
        'subtitle' => $subtitle,
        'eyebrow' => $eyebrow,
        'body' => $body,
        'highlight_text' => $highlightText,
        'image_path' => null,
        'background_image' => null,
        'button_primary_text' => $primaryText,
        'button_primary_url' => $primaryUrl,
        'button_secondary_text' => $secondaryText,
        'button_secondary_url' => $secondaryUrl,
        'content_json' => $contentJson !== [] ? json_encode($contentJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : null,
        'is_enabled' => 1,
        'sort_order' => $sortOrder,
    ];
}

function site_editor_seed_theme_defaults(array $theme, bool $updateExisting): int
{
    $defaults = site_editor_default_theme_settings($theme);
    $stmt = db()->prepare(
        'INSERT INTO site_theme_settings (setting_key, setting_value, created_at, updated_at)
         VALUES (:setting_key, :setting_value, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $updateStmt = db()->prepare(
        'UPDATE site_theme_settings SET setting_value = :setting_value, updated_at = UTC_TIMESTAMP() WHERE setting_key = :setting_key'
    );
    $count = 0;

    foreach ($defaults as $key => $value) {
        $existing = site_editor_theme_setting_exists($key);
        if ($existing && !$updateExisting) {
            continue;
        }

        if ($existing) {
            $updateStmt->execute([':setting_key' => $key, ':setting_value' => $value]);
        } else {
            $stmt->execute([':setting_key' => $key, ':setting_value' => $value]);
        }
        $count++;
    }

    return $count;
}

function site_editor_default_theme_settings(array $theme = []): array
{
    $colors = $theme['colors'] ?? [];

    return [
        'body_class' => (string)($theme['body_class'] ?? 'theme-red-sentinel'),
        'glow_class' => (string)($theme['glow_class'] ?? 'glow-red'),
        'primary_color' => (string)($colors['primary'] ?? '#ff2525'),
        'secondary_color' => (string)($colors['secondary'] ?? '#ff4a4a'),
        'accent_color' => (string)($colors['accent'] ?? '#ff2525'),
        'background_color' => (string)($colors['background'] ?? '#030303'),
        'card_background' => (string)($colors['card_background'] ?? 'rgba(255, 255, 255, 0.04)'),
        'text_color' => (string)($colors['text'] ?? '#ffffff'),
        'muted_text_color' => (string)($colors['muted_text'] ?? '#a8a8a8'),
        'border_color' => (string)($colors['border'] ?? 'rgba(255, 255, 255, 0.12)'),
    ];
}

function site_editor_theme_setting_exists(string $key): bool
{
    $stmt = db()->prepare('SELECT id FROM site_theme_settings WHERE setting_key = :setting_key LIMIT 1');
    $stmt->execute([':setting_key' => $key]);

    return (bool)$stmt->fetch();
}

function site_editor_admin_section_by_page_key(int $pageId, string $sectionKey): ?array
{
    $stmt = db()->prepare('SELECT * FROM site_sections WHERE page_id = :page_id AND section_key = :section_key LIMIT 1');
    $stmt->execute([':page_id' => $pageId, ':section_key' => $sectionKey]);
    $section = $stmt->fetch();

    return is_array($section) ? $section : null;
}

function cms_normalize_page_slug(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9_]/', '', $slug) ?? '';

    return in_array($slug, cms_allowed_page_slugs(), true) ? $slug : '';
}

function cms_normalize_key(string $key, int $maxLength): string
{
    $key = strtolower(trim($key));
    $key = preg_replace('/[^a-z0-9_-]/', '', $key) ?? '';

    return substr($key, 0, $maxLength);
}

function site_editor_trim_nullable(mixed $value, int $maxLength = 0): ?string
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    return $maxLength > 0 ? substr($value, 0, $maxLength) : $value;
}

function site_editor_normalize_public_media_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    $path = str_replace('\\', '/', $path);
    if (
        str_contains($path, '..') ||
        str_contains($path, ':') ||
        preg_match('/[\x00-\x1F"\']/', $path)
    ) {
        return '';
    }

    if (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }

    $allowedPrefixes = ['/uploads/', '/assets/img/', '/assets/'];
    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($path, $prefix)) {
            return substr($path, 0, 500);
        }
    }

    return '';
}

function site_editor_is_safe_public_url(string $url): bool
{
    return site_editor_safe_public_url($url) !== '';
}

function site_editor_safe_public_url(string $url): string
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

function cms_preview_enabled(): bool
{
    return (string)($_GET['cms_preview'] ?? '') === '1' && !is_post_request();
}

function cms_preview_selected_section(): string
{
    return cms_normalize_key((string)($_GET['cms_section'] ?? ''), 120);
}

function cms_preview_section_classes(?array $section): string
{
    if (!cms_preview_enabled() || $section === null) {
        return '';
    }

    $sectionKey = cms_normalize_key((string)($section['section_key'] ?? ''), 120);
    if ($sectionKey === '') {
        return '';
    }

    $classes = ['cms-preview-section'];
    if (cms_preview_selected_section() === $sectionKey) {
        $classes[] = 'is-cms-preview-selected';
    }

    return ' ' . implode(' ', $classes);
}

function cms_preview_section_attrs(?array $section): string
{
    if (!cms_preview_enabled() || $section === null) {
        return '';
    }

    $sectionKey = cms_normalize_key((string)($section['section_key'] ?? ''), 120);
    if ($sectionKey === '') {
        return '';
    }

    return ' data-cms-section="' . e($sectionKey) . '"';
}

function cms_admin_preview_edit_link(?array $section): string
{
    if (
        !cms_preview_enabled() ||
        $section === null ||
        !function_exists('admin_is_logged_in') ||
        !admin_is_logged_in()
    ) {
        return '';
    }

    $sectionId = (int)($section['id'] ?? 0);
    if ($sectionId <= 0) {
        return '';
    }

    return '<a class="cms-preview-edit-link" href="' . e(site_url('/admin/site-editor-section.php?id=' . $sectionId)) . '" target="_top" rel="noopener">Edit section</a>';
}

function cms_public_page_path_for_slug(string $slug): string
{
    return match (cms_normalize_page_slug($slug)) {
        'home' => '/index.php',
        'product' => '/product.php',
        'pricing' => '/pricing.php',
        'pilot_review' => '/pilot-review.php',
        'docs' => '/docs.php',
        'contact' => '/contact.php',
        'login' => '/login.php',
        'register' => '/register.php',
        'dashboard' => '/dashboard.php',
        default => '/index.php',
    };
}

function cms_public_preview_url(string $slug, ?string $sectionKey = null): string
{
    $path = cms_public_page_path_for_slug($slug);
    $query = ['cms_preview' => '1'];
    $sectionKey = cms_normalize_key((string)$sectionKey, 120);
    if ($sectionKey !== '') {
        $query['cms_section'] = $sectionKey;
    }

    return site_url($path . '?' . http_build_query($query));
}

function cms_builder_preview_url(string $slug, ?string $sectionKey = null): string
{
    $slug = cms_normalize_page_slug($slug);
    if ($slug === '') {
        $slug = 'home';
    }

    $query = ['page' => $slug, 'cms_preview' => '1'];
    $sectionKey = cms_normalize_key((string)$sectionKey, 120);
    if ($sectionKey !== '') {
        $query['cms_section'] = $sectionKey;
    }

    return site_url('/admin/site-preview.php?' . http_build_query($query));
}
