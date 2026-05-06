<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_validator.php';
require_once __DIR__ . '/builder_pro_dynamic_tags.php';

function builder_pro_render_page(mixed $data, array $context = []): array
{
    if (is_string($data)) {
        try {
            $data = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return ['ok' => false, 'html' => '', 'css' => '', 'errors' => ['Builder JSON is not valid JSON.']];
        }
    }

    $errors = builder_pro_validate_page_json($data);
    if ($errors !== []) {
        return ['ok' => false, 'html' => '', 'css' => '', 'errors' => $errors];
    }

    $renderContext = builder_pro_render_context($data, $context);
    $state = ['css_rules' => [], 'media_rules' => [], 'warnings' => []];
    $html = builder_pro_render_element($data['tree'], $renderContext, $state);
    $css = builder_pro_render_css($state);

    return [
        'ok' => true,
        'html' => $html,
        'css' => $css,
        'warnings' => $state['warnings'],
    ];
}

function builder_pro_render_context(array $data, array $context): array
{
    $page = is_array($data['page'] ?? null) ? $data['page'] : [];
    $context['site'] = array_merge([
        'name' => 'SentinelHunter',
        'tagline' => 'Security scanner',
    ], is_array($context['site'] ?? null) ? $context['site'] : []);
    $context['page'] = array_merge([
        'title' => (string)($page['title'] ?? ''),
        'slug' => (string)($page['slug'] ?? ''),
    ], is_array($context['page'] ?? null) ? $context['page'] : []);
    $context['user'] = is_array($context['user'] ?? null) ? $context['user'] : [];
    $context['license'] = is_array($context['license'] ?? null) ? $context['license'] : [];

    return $context;
}

function builder_pro_render_element(array $element, array $context, array &$state): string
{
    $type = (string)($element['type'] ?? '');
    if (!in_array($type, builder_pro_allowed_element_types(), true)) {
        $state['warnings'][] = 'Skipped unknown element type.';
        return '';
    }

    $settings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
    $content = is_array($settings['content'] ?? null) ? $settings['content'] : [];
    $children = '';
    foreach (($element['children'] ?? []) as $child) {
        if (is_array($child)) {
            $children .= builder_pro_render_element($child, $context, $state);
        }
    }

    $classes = builder_pro_element_classes($element);
    builder_pro_collect_element_css($element, $classes['id_class'], $state);
    $attrs = builder_pro_element_attrs($element, $classes);

    return match ($type) {
        'page' => '<div' . $attrs . '>' . $children . '</div>',
        'section' => '<section' . $attrs . '>' . $children . '</section>',
        'container', 'grid', 'column', 'repeater' => '<div' . $attrs . '>' . $children . '</div>',
        'heading' => builder_pro_render_heading($attrs, $content, $context),
        'text', 'dynamic_text' => builder_pro_render_text($attrs, $content, $context),
        'image' => builder_pro_render_image($attrs, $content),
        'button' => builder_pro_render_button($attrs, $content, $context),
        'link' => builder_pro_render_link($attrs, $content, $context),
        'icon' => builder_pro_render_icon($attrs, $content, $context),
        'nav' => builder_pro_render_nav($attrs, $content, $children, $context),
        'form' => builder_pro_render_form_placeholder($attrs, $content, $children, $context),
        'pricing_card' => builder_pro_render_pricing_card($attrs, $content, $context),
        'faq' => builder_pro_render_faq($attrs, $content, $context),
        'testimonial' => builder_pro_render_testimonial($attrs, $content, $context),
        'code_snippet' => builder_pro_render_code_snippet($attrs, $content),
        default => '',
    };
}

function builder_pro_element_classes(array $element): array
{
    $id = builder_pro_safe_css_identifier((string)($element['id'] ?? 'element'));
    $type = builder_pro_safe_css_identifier((string)($element['type'] ?? 'element'));
    $classes = ['sbp-el', 'sbp-type-' . $type, 'sbp-id-' . $id];
    $advanced = $element['settings']['advanced'] ?? [];
    $customClasses = is_array($advanced) ? ($advanced['custom_classes'] ?? []) : [];
    if (is_string($customClasses)) {
        $customClasses = preg_split('/\s+/', trim($customClasses)) ?: [];
    }
    if (is_array($customClasses)) {
        foreach ($customClasses as $class) {
            if (is_string($class) && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,80}$/', $class)) {
                $classes[] = $class;
            }
        }
    }

    return ['id_class' => 'sbp-id-' . $id, 'class_attr' => implode(' ', array_unique($classes))];
}

function builder_pro_element_attrs(array $element, array $classes): string
{
    $settings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
    $advanced = is_array($settings['advanced'] ?? null) ? $settings['advanced'] : [];
    $attrs = [
        'class' => $classes['class_attr'],
        'data-sbp-element' => (string)($element['id'] ?? ''),
    ];
    if (isset($advanced['anchor_id']) && is_string($advanced['anchor_id']) && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,119}$/', $advanced['anchor_id'])) {
        $attrs['id'] = $advanced['anchor_id'];
    }

    return builder_pro_attrs($attrs);
}

function builder_pro_render_heading(string $attrs, array $content, array $context): string
{
    $level = (int)($content['level'] ?? 2);
    $level = max(1, min(6, $level));
    $text = builder_pro_content_text($content, 'text', $context);

    return '<h' . $level . $attrs . '>' . builder_pro_escape($text) . '</h' . $level . '>';
}

function builder_pro_render_text(string $attrs, array $content, array $context): string
{
    return '<p' . $attrs . '>' . builder_pro_escape(builder_pro_content_text($content, 'text', $context)) . '</p>';
}

function builder_pro_render_image(string $attrs, array $content): string
{
    $path = (string)($content['image_path'] ?? '');
    if (!builder_pro_validate_media_path($path)) {
        return '';
    }
    $alt = (string)($content['alt_text'] ?? '');

    return '<img' . $attrs . builder_pro_attrs(['src' => $path, 'alt' => $alt, 'loading' => 'lazy']) . '>';
}

function builder_pro_render_button(string $attrs, array $content, array $context): string
{
    $url = (string)($content['button_url'] ?? '#');
    if (!builder_pro_validate_url($url)) {
        $url = '#';
    }
    $text = builder_pro_content_text($content, 'button_text', $context, 'Learn More');

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . builder_pro_escape($text) . '</a>';
}

function builder_pro_render_link(string $attrs, array $content, array $context): string
{
    $url = (string)($content['url'] ?? $content['link_url'] ?? '#');
    if (!builder_pro_validate_url($url)) {
        $url = '#';
    }
    $text = builder_pro_content_text($content, 'text', $context, 'Link');

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . builder_pro_escape($text) . '</a>';
}

function builder_pro_render_icon(string $attrs, array $content, array $context): string
{
    $icon = builder_pro_content_text($content, 'text', $context, '*');

    return '<span' . $attrs . ' aria-hidden="true">' . builder_pro_escape($icon) . '</span>';
}

function builder_pro_render_nav(string $attrs, array $content, string $children, array $context): string
{
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $html = '';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $url = (string)($item['url'] ?? '#');
        if (!builder_pro_validate_url($url)) {
            continue;
        }
        $html .= '<a href="' . builder_pro_escape_attr($url) . '">' . builder_pro_escape(builder_pro_resolve_dynamic_tags((string)($item['label'] ?? 'Link'), $context)) . '</a>';
    }

    return '<nav' . $attrs . '>' . $html . $children . '</nav>';
}

function builder_pro_render_form_placeholder(string $attrs, array $content, string $children, array $context): string
{
    $label = builder_pro_content_text($content, 'text', $context, 'Form');

    return '<div' . $attrs . ' role="group" aria-label="' . builder_pro_escape_attr($label) . '">' . $children . '</div>';
}

function builder_pro_render_pricing_card(string $attrs, array $content, array $context): string
{
    $name = builder_pro_content_text($content, 'name', $context, 'Plan');
    $price = builder_pro_content_text($content, 'price', $context, 'Manual');
    $features = is_array($content['features'] ?? null) ? $content['features'] : [];
    $html = '<article' . $attrs . '><h3>' . builder_pro_escape($name) . '</h3><strong>' . builder_pro_escape($price) . '</strong><ul>';
    foreach ($features as $feature) {
        if (is_scalar($feature)) {
            $html .= '<li>' . builder_pro_escape(builder_pro_resolve_dynamic_tags((string)$feature, $context)) . '</li>';
        }
    }

    return $html . '</ul></article>';
}

function builder_pro_render_faq(string $attrs, array $content, array $context): string
{
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $html = '<div' . $attrs . '>';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $html .= '<details><summary>' . builder_pro_escape(builder_pro_resolve_dynamic_tags((string)($item['question'] ?? ''), $context)) . '</summary><p>'
            . builder_pro_escape(builder_pro_resolve_dynamic_tags((string)($item['answer'] ?? ''), $context)) . '</p></details>';
    }

    return $html . '</div>';
}

function builder_pro_render_testimonial(string $attrs, array $content, array $context): string
{
    $quote = builder_pro_content_text($content, 'quote', $context);
    $name = builder_pro_content_text($content, 'name', $context);
    $role = builder_pro_content_text($content, 'role', $context);

    return '<figure' . $attrs . '><blockquote>' . builder_pro_escape($quote) . '</blockquote><figcaption>' . builder_pro_escape(trim($name . ' ' . $role)) . '</figcaption></figure>';
}

function builder_pro_render_code_snippet(string $attrs, array $content): string
{
    $code = (string)($content['code'] ?? $content['text'] ?? '');
    $language = preg_replace('/[^a-zA-Z0-9_+-]/', '', (string)($content['language'] ?? 'text')) ?: 'text';

    return '<pre' . $attrs . '><code class="language-' . builder_pro_escape_attr($language) . '">' . builder_pro_escape($code) . '</code></pre>';
}

function builder_pro_content_text(array $content, string $key, array $context, string $fallback = ''): string
{
    $value = (string)($content[$key] ?? $fallback);
    if (isset($content['dynamic_tag']) && is_string($content['dynamic_tag']) && $value === '') {
        $value = '{{' . trim($content['dynamic_tag'], '{} ') . '}}';
    }

    return builder_pro_resolve_dynamic_tags($value, $context);
}

function builder_pro_collect_element_css(array $element, string $idClass, array &$state): void
{
    $settings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
    $declarations = builder_pro_css_declarations($settings['style'] ?? [], $settings['advanced'] ?? []);
    if ($declarations !== '') {
        $state['css_rules'][] = '.' . $idClass . '{' . $declarations . '}';
    }

    $responsive = is_array($settings['responsive'] ?? null) ? $settings['responsive'] : [];
    foreach ($responsive as $breakpoint => $override) {
        if (!is_array($override) || !in_array($breakpoint, array_keys(builder_pro_breakpoints()), true)) {
            continue;
        }
        $responsiveDeclarations = builder_pro_css_declarations($override['style'] ?? [], $override['advanced'] ?? []);
        if ($responsiveDeclarations !== '') {
            $state['media_rules'][$breakpoint][] = '.' . $idClass . '{' . $responsiveDeclarations . '}';
        }
    }
}

function builder_pro_css_declarations(mixed $style, mixed $advanced): string
{
    $declarations = [];
    if (is_array($style)) {
        foreach ($style as $property => $value) {
            if (!is_string($property) || builder_pro_validate_style_value($property, $value) !== []) {
                continue;
            }
            $declarations = array_merge($declarations, builder_pro_style_property_to_css($property, $value));
        }
    }
    if (is_array($advanced)) {
        $declarations = array_merge($declarations, builder_pro_advanced_to_css($advanced));
    }

    return implode('', array_map(static fn (string $line): string => $line, $declarations));
}

function builder_pro_style_property_to_css(string $property, mixed $value): array
{
    if (builder_pro_css_value_is_unsafe($value)) {
        return [];
    }

    return match ($property) {
        'display' => ['display:' . $value . ';'],
        'flex_direction' => ['flex-direction:' . $value . ';'],
        'justify_content' => ['justify-content:' . $value . ';'],
        'align_items' => ['align-items:' . $value . ';'],
        'gap' => ['gap:' . $value . ';'],
        'width' => ['width:' . $value . ';'],
        'max_width' => ['max-width:' . $value . ';'],
        'grid_template_columns' => ['grid-template-columns:' . $value . ';'],
        'color' => ['color:' . $value . ';'],
        'background_color' => ['background-color:' . $value . ';'],
        'radius' => ['border-radius:' . $value . ';'],
        'typography' => is_array($value) ? builder_pro_typography_to_css($value) : [],
        'border' => is_array($value) ? builder_pro_border_to_css($value) : [],
        'shadow' => builder_pro_shadow_to_css($value),
        default => [],
    };
}

function builder_pro_typography_to_css(array $value): array
{
    $css = [];
    foreach (['family' => 'font-family', 'size' => 'font-size', 'weight' => 'font-weight', 'line_height' => 'line-height', 'letter_spacing' => 'letter-spacing'] as $key => $cssProperty) {
        if (isset($value[$key]) && !builder_pro_css_value_is_unsafe($value[$key])) {
            $css[] = $cssProperty . ':' . $value[$key] . ';';
        }
    }

    return $css;
}

function builder_pro_border_to_css(array $value): array
{
    $width = (string)($value['width'] ?? '1px');
    $style = (string)($value['style'] ?? 'solid');
    $color = (string)($value['color'] ?? '#ffffff');
    if (builder_pro_css_value_is_unsafe($width . $style . $color)) {
        return [];
    }

    return ['border:' . $width . ' ' . $style . ' ' . $color . ';'];
}

function builder_pro_shadow_to_css(mixed $value): array
{
    if ($value === 'none') {
        return ['box-shadow:none;'];
    }
    if (!is_array($value)) {
        return [];
    }
    if (($value['preset'] ?? '') === 'glow') {
        return ['box-shadow:0 0 36px rgba(255,37,37,0.28);'];
    }
    if (($value['preset'] ?? '') === 'soft') {
        return ['box-shadow:0 18px 50px rgba(0,0,0,0.22);'];
    }
    if (($value['preset'] ?? '') === 'deep') {
        return ['box-shadow:0 28px 80px rgba(0,0,0,0.38);'];
    }

    return [];
}

function builder_pro_advanced_to_css(array $advanced): array
{
    $css = [];
    foreach (['margin', 'padding'] as $property) {
        if (!array_key_exists($property, $advanced)) {
            continue;
        }
        $value = $advanced[$property];
        if (builder_pro_is_safe_length($value)) {
            $css[] = $property . ':' . $value . ';';
        } elseif (is_array($value)) {
            foreach (['top', 'right', 'bottom', 'left'] as $side) {
                if (isset($value[$side]) && builder_pro_is_safe_length($value[$side])) {
                    $css[] = $property . '-' . $side . ':' . $value[$side] . ';';
                }
            }
        }
    }
    if (isset($advanced['z_index']) && (is_int($advanced['z_index']) || preg_match('/^-?\d{1,5}$/', (string)$advanced['z_index']))) {
        $css[] = 'z-index:' . (string)$advanced['z_index'] . ';';
    }

    return $css;
}

function builder_pro_render_css(array $state): string
{
    $css = implode("\n", $state['css_rules']);
    $breakpoints = builder_pro_breakpoints();
    foreach (($state['media_rules'] ?? []) as $breakpoint => $rules) {
        if (!is_array($rules) || !isset($breakpoints[$breakpoint])) {
            continue;
        }
        $query = match ($breakpoint) {
            'tablet' => '@media (min-width:681px) and (max-width:1024px)',
            'mobile' => '@media (max-width:680px)',
            'desktop' => '@media (min-width:1025px)',
            default => '',
        };
        if ($query !== '') {
            $css .= "\n" . $query . '{' . implode('', $rules) . '}';
        }
    }

    return $css;
}

function builder_pro_css_value_is_unsafe(mixed $value): bool
{
    if (is_array($value)) {
        foreach ($value as $item) {
            if (builder_pro_css_value_is_unsafe($item)) {
                return true;
            }
        }
        return false;
    }

    $value = (string)$value;

    return preg_match('/(?:<|>|javascript\s*:|expression\s*\(|<\?(?:php|=)?)/i', $value) === 1;
}

function builder_pro_attrs(array $attrs): string
{
    $html = '';
    foreach ($attrs as $name => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        $html .= ' ' . $name . '="' . builder_pro_escape_attr((string)$value) . '"';
    }

    return $html;
}

function builder_pro_safe_css_identifier(string $value): string
{
    $value = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $value) ?: 'element');
    $value = trim($value, '-_');

    return $value !== '' ? $value : 'element';
}

function builder_pro_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function builder_pro_escape_attr(string $value): string
{
    return builder_pro_escape($value);
}
