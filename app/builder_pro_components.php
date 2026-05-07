<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_validator.php';

function builder_pro_render_component_by_type(string $type, array $content, array $context = []): string
{
    $type = builder_pro_component_key($type);

    return match ($type) {
        'feature_grid', 'security_feature_grid', 'signals', 'cards' => builder_pro_render_feature_grid_component(builder_pro_component_items($content, ['items', 'cards', 'features', 'signals', 'blocks']), $context),
        'pricing', 'pricing_cards', 'pricing_matrix' => builder_pro_render_pricing_component(builder_pro_component_items($content, ['items', 'cards', 'pricing_cards']), $context),
        'faq', 'faq_accordion' => builder_pro_render_faq_component(builder_pro_component_items($content, ['items', 'faq']), $context),
        'timeline', 'process_timeline' => builder_pro_render_timeline_component(builder_pro_component_items($content, ['items', 'steps', 'timeline']), $context),
        'metrics', 'metrics_dashboard', 'stats_strip', 'dashboard_mockup' => builder_pro_render_metrics_component(builder_pro_component_items($content, ['items', 'panels', 'stats', 'metrics', 'cards']), $context),
        'docs_grid', 'docs_resource_grid', 'docs_blocks' => builder_pro_render_docs_grid_component(builder_pro_component_items($content, ['items', 'cards', 'blocks', 'docs']), $context),
        'trust_badges', 'trust_badge_row' => builder_pro_render_trust_badges_component(builder_pro_component_items($content, ['items', 'badges', 'trust_badges', 'cards']), $context),
        'contact_cta', 'contact_cta_panel', 'contact_cards' => builder_pro_render_contact_cta_component(builder_pro_component_items($content, ['items', 'contact_cards', 'cards']), $context),
        'code_snippet', 'code_snippet_panel' => builder_pro_render_code_snippet_component($content, $context),
        'visual_placeholder', 'radar', 'media_panel' => builder_pro_render_visual_placeholder((string)($content['placeholder_type'] ?? $type), (string)($content['label'] ?? $content['title'] ?? 'Visual placeholder')),
        default => '',
    };
}

function builder_pro_render_feature_grid_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('feature_grid', 'Feature content');
    }

    $html = '<div class="sbp-component sbp-component-grid sbp-feature-grid">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = builder_pro_component_text_from($item, ['title', 'label', 'name', 'value'], 'Signal');
        $body = builder_pro_component_text_from($item, ['body', 'text', 'description', 'subtitle'], '');
        $tag = builder_pro_component_text_from($item, ['tag', 'severity', 'category', 'status'], '');
        $url = builder_pro_component_url_from($item, ['link_url', 'url', 'href']);
        $linkText = builder_pro_component_text_from($item, ['link_text', 'button_text'], 'Learn more');
        $icon = builder_pro_component_text_from($item, ['icon'], '');

        $html .= '<article class="sbp-component-card">';
        if ($tag !== '') {
            $html .= '<span class="sbp-component-kicker">' . builder_pro_component_escape($tag) . '</span>';
        }
        if ($icon !== '') {
            $html .= '<span class="sbp-component-icon" aria-hidden="true">' . builder_pro_component_escape($icon) . '</span>';
        }
        $html .= '<h3>' . builder_pro_component_escape($title) . '</h3>';
        if ($body !== '') {
            $html .= '<p>' . builder_pro_component_escape($body) . '</p>';
        }
        if ($url !== '') {
            $html .= '<a href="' . builder_pro_component_attr($url) . '">' . builder_pro_component_escape($linkText) . '</a>';
        }
        $html .= '</article>';
    }

    return $html . '</div>';
}

function builder_pro_render_pricing_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('pricing', 'Pricing cards');
    }

    $html = '<div class="sbp-component sbp-pricing-grid">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = builder_pro_component_text_from($item, ['name', 'title', 'label'], 'Plan');
        $price = builder_pro_component_text_from($item, ['price', 'value'], 'Manual');
        $note = builder_pro_component_text_from($item, ['billing_note', 'note', 'body', 'description'], '');
        $badge = builder_pro_component_text_from($item, ['badge', 'tag'], '');
        $buttonText = builder_pro_component_text_from($item, ['button_text', 'cta_text'], 'Choose plan');
        $buttonUrl = builder_pro_component_url_from($item, ['button_url', 'url', 'link_url']);
        $features = builder_pro_component_items($item, ['features', 'items']);
        $highlighted = !empty($item['highlighted']) || !empty($item['recommended']);

        $html .= '<article class="sbp-price-card' . ($highlighted ? ' is-highlighted' : '') . '">';
        if ($badge !== '') {
            $html .= '<span class="sbp-component-kicker">' . builder_pro_component_escape($badge) . '</span>';
        }
        $html .= '<h3>' . builder_pro_component_escape($name) . '</h3><strong>' . builder_pro_component_escape($price) . '</strong>';
        if ($note !== '') {
            $html .= '<p>' . builder_pro_component_escape($note) . '</p>';
        }
        if ($features !== []) {
            $html .= '<ul>';
            foreach ($features as $feature) {
                $featureText = is_array($feature) ? builder_pro_component_text_from($feature, ['text', 'title', 'label'], '') : builder_pro_component_scalar_text($feature);
                if ($featureText !== '') {
                    $html .= '<li>' . builder_pro_component_escape($featureText) . '</li>';
                }
            }
            $html .= '</ul>';
        }
        if ($buttonUrl !== '') {
            $html .= '<a class="sbp-component-button" href="' . builder_pro_component_attr($buttonUrl) . '">' . builder_pro_component_escape($buttonText) . '</a>';
        }
        $html .= '</article>';
    }

    return $html . '</div>';
}

function builder_pro_render_faq_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('faq', 'FAQ');
    }

    $html = '<div class="sbp-component sbp-faq-list">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $question = builder_pro_component_text_from($item, ['question', 'title', 'label'], 'Question');
        $answer = builder_pro_component_text_from($item, ['answer', 'body', 'text', 'description'], '');
        $category = builder_pro_component_text_from($item, ['category', 'tag'], '');
        $html .= '<details class="sbp-faq-item">';
        $html .= '<summary>' . builder_pro_component_escape($question) . '</summary>';
        if ($category !== '') {
            $html .= '<span class="sbp-component-kicker">' . builder_pro_component_escape($category) . '</span>';
        }
        $html .= '<p>' . builder_pro_component_escape($answer) . '</p></details>';
    }

    return $html . '</div>';
}

function builder_pro_render_timeline_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('timeline', 'Process timeline');
    }

    $html = '<ol class="sbp-component sbp-timeline">';
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            continue;
        }
        $step = builder_pro_component_text_from($item, ['step_label', 'step', 'label', 'status'], 'Step ' . (string)($index + 1));
        $title = builder_pro_component_text_from($item, ['title', 'name'], $step);
        $body = builder_pro_component_text_from($item, ['body', 'text', 'description'], '');
        $duration = builder_pro_component_text_from($item, ['duration'], '');
        $html .= '<li><span class="sbp-timeline-step">' . builder_pro_component_escape($step) . '</span><h3>' . builder_pro_component_escape($title) . '</h3>';
        if ($body !== '') {
            $html .= '<p>' . builder_pro_component_escape($body) . '</p>';
        }
        if ($duration !== '') {
            $html .= '<small>' . builder_pro_component_escape($duration) . '</small>';
        }
        $html .= '</li>';
    }

    return $html . '</ol>';
}

function builder_pro_render_metrics_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('dashboard', 'Dashboard metrics');
    }

    $html = '<div class="sbp-component sbp-metrics-grid">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $value = builder_pro_component_text_from($item, ['metric_value', 'value', 'number'], 'Metric');
        $label = builder_pro_component_text_from($item, ['label', 'title', 'name'], 'Signal');
        $trend = builder_pro_component_text_from($item, ['trend', 'status', 'tag'], '');
        $body = builder_pro_component_text_from($item, ['description', 'body', 'text'], '');
        $html .= '<article class="sbp-metric-card"><strong>' . builder_pro_component_escape($value) . '</strong><span>' . builder_pro_component_escape($label) . '</span>';
        if ($trend !== '') {
            $html .= '<em>' . builder_pro_component_escape($trend) . '</em>';
        }
        if ($body !== '') {
            $html .= '<p>' . builder_pro_component_escape($body) . '</p>';
        }
        $html .= '</article>';
    }

    return $html . '</div>';
}

function builder_pro_render_docs_grid_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('docs', 'Docs resources');
    }

    $html = '<div class="sbp-component sbp-docs-grid">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = builder_pro_component_text_from($item, ['title', 'doc', 'label', 'name'], 'Resource');
        $body = builder_pro_component_text_from($item, ['body', 'text', 'description'], '');
        $category = builder_pro_component_text_from($item, ['category', 'tag'], '');
        $url = builder_pro_component_url_from($item, ['link_url', 'url', 'href']);
        $linkText = builder_pro_component_text_from($item, ['link_text', 'button_text'], 'Open resource');
        $html .= '<article class="sbp-component-card sbp-doc-card">';
        if ($category !== '') {
            $html .= '<span class="sbp-component-kicker">' . builder_pro_component_escape($category) . '</span>';
        }
        $html .= '<h3>' . builder_pro_component_escape($title) . '</h3>';
        if ($body !== '') {
            $html .= '<p>' . builder_pro_component_escape($body) . '</p>';
        }
        if ($url !== '') {
            $html .= '<a href="' . builder_pro_component_attr($url) . '">' . builder_pro_component_escape($linkText) . '</a>';
        }
        $html .= '</article>';
    }

    return $html . '</div>';
}

function builder_pro_render_trust_badges_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('trust', 'Trust badges');
    }

    $html = '<div class="sbp-component sbp-trust-row">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = builder_pro_component_text_from($item, ['label', 'title', 'name'], 'Trusted');
        $body = builder_pro_component_text_from($item, ['body', 'text', 'description'], '');
        $icon = builder_pro_component_text_from($item, ['icon'], '');
        $html .= '<span class="sbp-trust-badge">';
        if ($icon !== '') {
            $html .= '<b aria-hidden="true">' . builder_pro_component_escape($icon) . '</b>';
        }
        $html .= '<strong>' . builder_pro_component_escape($label) . '</strong>';
        if ($body !== '') {
            $html .= '<small>' . builder_pro_component_escape($body) . '</small>';
        }
        $html .= '</span>';
    }

    return $html . '</div>';
}

function builder_pro_render_contact_cta_component(array $items, array $context = []): string
{
    if ($items === []) {
        return builder_pro_render_visual_placeholder('contact', 'Contact panel');
    }

    $html = '<div class="sbp-component sbp-contact-panel">';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = builder_pro_component_text_from($item, ['title', 'label', 'name'], 'Contact');
        $body = builder_pro_component_text_from($item, ['body', 'text', 'description'], '');
        $url = builder_pro_component_url_from($item, ['url', 'link_url', 'button_url']);
        $linkText = builder_pro_component_text_from($item, ['link_text', 'button_text'], 'Contact');
        $html .= '<article class="sbp-component-card"><h3>' . builder_pro_component_escape($title) . '</h3>';
        if ($body !== '') {
            $html .= '<p>' . builder_pro_component_escape($body) . '</p>';
        }
        if ($url !== '') {
            $html .= '<a class="sbp-component-button" href="' . builder_pro_component_attr($url) . '">' . builder_pro_component_escape($linkText) . '</a>';
        }
        $html .= '</article>';
    }

    return $html . '</div>';
}

function builder_pro_render_code_snippet_component(array $data, array $context = []): string
{
    $rawCode = $data['code'] ?? $data['text'] ?? '';
    $code = is_array($rawCode) || is_object($rawCode) ? '' : str_replace("\0", '', (string)$rawCode);
    $language = preg_replace('/[^a-zA-Z0-9_+-]/', '', (string)($data['language'] ?? 'text')) ?: 'text';
    $label = builder_pro_component_text_from($data, ['label', 'title'], strtoupper($language));

    return '<figure class="sbp-component sbp-code-panel"><figcaption>' . builder_pro_component_escape($label) . '</figcaption><pre><code class="language-' . builder_pro_component_attr($language) . '">' . builder_pro_component_escape($code) . '</code></pre></figure>';
}

function builder_pro_render_visual_placeholder(string $type, ?string $label = null): string
{
    $type = builder_pro_component_key($type);
    $safeLabel = $label !== null && trim($label) !== '' ? $label : ucwords(str_replace('_', ' ', $type));
    if (stripos($safeLabel, 'Structured CMS data preserved') !== false || stripos($safeLabel, 'Imported CMS Structured Data') !== false) {
        $safeLabel = 'CMS structured content';
    }
    $variant = in_array($type, ['radar', 'dashboard', 'media_panel', 'visual_placeholder', 'feature_grid', 'pricing', 'faq', 'timeline', 'metrics', 'docs', 'trust', 'contact'], true)
        ? $type
        : 'visual_placeholder';

    return '<div class="sbp-component sbp-visual-placeholder sbp-visual-placeholder--' . builder_pro_component_attr($variant) . '">'
        . '<span class="sbp-radar-ring sbp-radar-ring-one" aria-hidden="true"></span>'
        . '<span class="sbp-radar-ring sbp-radar-ring-two" aria-hidden="true"></span>'
        . '<span class="sbp-radar-sweep" aria-hidden="true"></span>'
        . '<strong>' . builder_pro_component_escape($safeLabel) . '</strong>'
        . '<small>Editable structured content - JSON/component editor</small>'
        . '</div>';
}

function builder_pro_component_items(array $data, array $keys): array
{
    foreach ($keys as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            return array_values($data[$key]);
        }
    }

    $isList = array_keys($data) === range(0, count($data) - 1);
    return $isList ? array_values($data) : [];
}

function builder_pro_component_text_from(array $data, array $keys, string $fallback = ''): string
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $data)) {
            continue;
        }
        $text = builder_pro_component_scalar_text($data[$key]);
        if ($text !== '') {
            return $text;
        }
    }

    return $fallback;
}

function builder_pro_component_url_from(array $data, array $keys): string
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $data)) {
            continue;
        }
        $url = trim(builder_pro_component_scalar_text($data[$key]));
        if ($url !== '' && builder_pro_validate_url($url)) {
            return $url;
        }
    }

    return '';
}

function builder_pro_component_scalar_text(mixed $value): string
{
    if (is_array($value) || is_object($value)) {
        return '';
    }
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    $text = trim((string)$value);
    if (function_exists('builder_pro_sanitize_text')) {
        $text = builder_pro_sanitize_text($text);
    } else {
        $text = trim(strip_tags($text));
    }
    if (builder_pro_string_has_unsafe_code($text)) {
        return '';
    }

    return $text;
}

function builder_pro_component_key(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9_]+/', '_', $value) ?: '';

    return trim($value, '_');
}

function builder_pro_component_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function builder_pro_component_attr(string $value): string
{
    return builder_pro_component_escape($value);
}
