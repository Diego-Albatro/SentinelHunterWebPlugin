<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_validator.php';
require_once __DIR__ . '/builder_pro_dynamic_tags.php';
require_once __DIR__ . '/builder_pro_components.php';
require_once __DIR__ . '/builder_pro_preview_css.php';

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
    $html = '<div class="sbp-rendered-page sbp-editor-preview">' . builder_pro_render_element($data['tree'], $renderContext, $state) . '</div>';
    $css = builder_pro_preview_css($renderContext) . "\n" . builder_pro_render_css($state);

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
    $context['builder_pro_preview'] = !empty($context['builder_pro_preview']);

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
    $attrs = builder_pro_element_attrs($element, $classes, $context);

    return match ($type) {
        'page' => '<div' . $attrs . '>' . $children . '</div>',
        'global_header' => '<div' . $attrs . '>' . $children . '</div>',
        'header' => '<header' . $attrs . '>' . $children . '</header>',
        'section' => builder_pro_render_section($attrs, $content, $children, $context),
        'page_content' => '<main' . $attrs . '>' . builder_pro_children_or_placeholder($children, $context, 'Page Content', 'Drop sections or containers here.') . '</main>',
        'container', 'grid', 'column' => builder_pro_render_layout_element($attrs, $children, $context, $type),
        'repeater' => builder_pro_render_repeater($attrs, $content, $children, $context),
        'global_footer' => '<div' . $attrs . '>' . $children . '</div>',
        'footer' => '<footer' . $attrs . '>' . $children . '</footer>',
        'footer_column' => '<div' . $attrs . '>' . $children . '</div>',
        'footer_nav' => '<nav' . $attrs . '>' . $children . '</nav>',
        'logo' => builder_pro_render_logo($attrs, $content, $context),
        'heading' => builder_pro_render_heading($attrs, $content, $context),
        'text', 'dynamic_text' => builder_pro_render_text($attrs, $content, $context),
        'image' => builder_pro_render_image($attrs, $content, $context),
        'button' => builder_pro_render_button($attrs, $content, $context),
        'link' => builder_pro_render_link($attrs, $content, $context),
        'icon' => builder_pro_render_icon($attrs, $content, $context),
        'nav' => builder_pro_render_nav($attrs, $content, $children, $context),
        'nav_item' => builder_pro_render_nav_item($attrs, $content, $context),
        'social_link' => builder_pro_render_nav_item($attrs, $content, $context),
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

function builder_pro_element_attrs(array $element, array $classes, array $context = []): string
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
    if (!empty($context['builder_pro_preview'])) {
        $nodeType = (string)($element['type'] ?? '');
        $attrs['data-sbp-node-id'] = (string)($element['id'] ?? '');
        $attrs['data-sbp-node-type'] = $nodeType;
        $attrs['data-sbp-node-name'] = (string)($element['name'] ?? '');
        $attrs['data-sbp-editable'] = '1';
        if (builder_pro_preview_drop_target_type($nodeType)) {
            $attrs['data-sbp-drop-target'] = '1';
        }
    }

    return builder_pro_attrs($attrs);
}

function builder_pro_preview_drop_target_type(string $type): bool
{
    return in_array($type, ['page_content', 'section', 'container', 'grid', 'column', 'footer_column'], true);
}

function builder_pro_inline_field_attrs(array $context, string $field): string
{
    if (empty($context['builder_pro_preview'])) {
        return '';
    }

    return builder_pro_attrs([
        'data-sbp-content-field' => $field,
        'data-sbp-inline-editable' => '1',
    ]);
}

function builder_pro_inline_text(array $context, string $field, string $text): string
{
    $escaped = builder_pro_escape($text);
    if (empty($context['builder_pro_preview'])) {
        return $escaped;
    }

    return '<span' . builder_pro_inline_field_attrs($context, $field) . '>' . $escaped . '</span>';
}

function builder_pro_render_heading(string $attrs, array $content, array $context): string
{
    $level = (int)($content['level'] ?? 2);
    $level = max(1, min(6, $level));
    $text = builder_pro_content_text($content, 'text', $context);

    return '<h' . $level . $attrs . '>' . builder_pro_inline_text($context, 'text', $text) . '</h' . $level . '>';
}

function builder_pro_render_text(string $attrs, array $content, array $context): string
{
    return '<p' . $attrs . '>' . builder_pro_inline_text($context, 'text', builder_pro_content_text($content, 'text', $context)) . '</p>';
}

function builder_pro_render_image(string $attrs, array $content, array $context = []): string
{
    $attrs = preg_replace('/class="/', 'class="sbp-image-block ', $attrs, 1) ?? $attrs;
    $path = (string)($content['image_path'] ?? '');
    $alt = (string)($content['alt_text'] ?? 'Builder image');
    $frame = '';
    if (!builder_pro_validate_media_path($path)) {
        if (!empty($context['builder_pro_preview'])) {
            $frame = '<figure class="sbp-image-frame">'
                . '<div class="sbp-image-placeholder sbp-builder-image-placeholder" role="img" aria-label="' . builder_pro_escape_attr($alt) . '">'
                . '<span aria-hidden="true"></span><strong>Image Placeholder</strong><small>' . builder_pro_escape($alt !== '' ? $alt : 'Select media or paste an image path.') . '</small>'
                . '</div></figure>';

            return '<div' . $attrs . '>' . $frame . '</div>';
        }

        return '';
    }

    $image = '<figure class="sbp-image-frame"><img class="sbp-image"'
        . builder_pro_attrs(['src' => $path, 'alt' => $alt, 'loading' => 'lazy'])
        . '></figure>';
    $url = (string)($content['link_url'] ?? '');
    if ($url !== '' && builder_pro_validate_url($url)) {
        $image = '<a class="sbp-image-link" href="' . builder_pro_escape_attr($url) . '">' . $image . '</a>';
    }

    return '<div' . $attrs . '>' . $image . '</div>';
}

function builder_pro_render_button(string $attrs, array $content, array $context): string
{
    $url = (string)($content['button_url'] ?? '#');
    if (!builder_pro_validate_url($url)) {
        $url = '#';
    }
    $text = builder_pro_content_text($content, 'button_text', $context, 'Learn More');

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . builder_pro_inline_text($context, 'button_text', $text) . '</a>';
}

function builder_pro_render_link(string $attrs, array $content, array $context): string
{
    $url = (string)($content['url'] ?? $content['link_url'] ?? '#');
    if (!builder_pro_validate_url($url)) {
        $url = '#';
    }
    $text = builder_pro_content_text($content, 'text', $context, 'Link');

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . builder_pro_inline_text($context, 'text', $text) . '</a>';
}

function builder_pro_render_icon(string $attrs, array $content, array $context): string
{
    $icon = builder_pro_content_text($content, 'text', $context, '*');

    return '<span' . $attrs . ' aria-hidden="true">' . builder_pro_escape($icon) . '</span>';
}

function builder_pro_render_logo(string $attrs, array $content, array $context): string
{
    $url = (string)($content['url'] ?? '/');
    if (!builder_pro_validate_url($url)) {
        $url = '/';
    }
    $text = builder_pro_content_text($content, 'text', $context, 'SentinelHunter');
    $tagline = builder_pro_content_text($content, 'tagline', $context);
    $imagePath = (string)($content['image_path'] ?? '');
    $alt = (string)($content['alt_text'] ?? $text);

    $inner = '';
    if ($imagePath !== '' && builder_pro_validate_media_path($imagePath)) {
        $inner .= '<img src="' . builder_pro_escape_attr($imagePath) . '" alt="' . builder_pro_escape_attr($alt) . '" loading="lazy">';
    }
    $inner .= '<span class="sbp-logo-copy"><strong' . builder_pro_inline_field_attrs($context, 'text') . '>' . builder_pro_escape($text) . '</strong>';
    if ($tagline !== '') {
        $inner .= '<small' . builder_pro_inline_field_attrs($context, 'tagline') . '>' . builder_pro_escape($tagline) . '</small>';
    }

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . $inner . '</span></a>';
}

function builder_pro_render_nav_item(string $attrs, array $content, array $context): string
{
    $url = (string)($content['url'] ?? $content['link_url'] ?? $content['button_url'] ?? '#');
    if (!builder_pro_validate_url($url)) {
        $url = '#';
    }
    $text = builder_pro_content_text($content, 'text', $context, 'Link');

    return '<a' . $attrs . builder_pro_attrs(['href' => $url]) . '>' . builder_pro_inline_text($context, 'text', $text) . '</a>';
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
        $html .= '<a href="' . builder_pro_escape_attr($url) . '">' . builder_pro_inline_text($context, 'text', builder_pro_resolve_dynamic_tags((string)($item['label'] ?? 'Link'), $context)) . '</a>';
    }

    return '<nav' . $attrs . '>' . $html . $children . '</nav>';
}

function builder_pro_render_form_placeholder(string $attrs, array $content, string $children, array $context): string
{
    $label = builder_pro_content_text($content, 'text', $context, 'Form');

    return '<div' . $attrs . ' role="group" aria-label="' . builder_pro_escape_attr($label) . '">' . $children . '</div>';
}

function builder_pro_render_section(string $attrs, array $content, string $children, array $context): string
{
    $component = '';
    $sourceJson = is_array($content['source_content_json'] ?? null) ? $content['source_content_json'] : [];
    $sourceType = builder_pro_component_key((string)($content['source_section_type'] ?? ''));
    if ($sourceJson !== [] && $sourceType !== '') {
        $component = builder_pro_render_component_by_type($sourceType, $sourceJson, $context);
    }
    if ($component === '' && $sourceJson !== []) {
        $component = builder_pro_render_component_by_type('cards', $sourceJson, $context);
    }
    if ($component === '' && $sourceJson !== []) {
        $component = builder_pro_render_visual_placeholder('visual_placeholder', $sourceType !== '' ? ucwords(str_replace('_', ' ', $sourceType)) : 'Structured content');
    }

    $body = $children . $component;

    return '<section' . $attrs . '>' . builder_pro_children_or_placeholder($body, $context, 'Empty Section', 'Drop widgets here.') . '</section>';
}

function builder_pro_render_layout_element(string $attrs, string $children, array $context, string $type): string
{
    $labels = [
        'container' => ['Empty Container', 'Drop headings, text, images, buttons, or nested layout blocks here.'],
        'grid' => ['Empty Grid', 'Drop columns or cards here.'],
        'column' => ['Grid Column', 'Drop widgets inside this column.'],
    ];
    $label = $labels[$type] ?? ['Empty Block', 'Drop widgets here.'];

    return '<div' . $attrs . '>' . builder_pro_children_or_placeholder($children, $context, $label[0], $label[1]) . '</div>';
}

function builder_pro_children_or_placeholder(string $children, array $context, string $label, string $copy): string
{
    if (trim($children) !== '' || empty($context['builder_pro_preview'])) {
        return $children;
    }

    return '<div class="sbp-empty-placeholder sbp-editor-only"><strong>' . builder_pro_escape($label) . '</strong><span>' . builder_pro_escape($copy) . '</span></div>';
}

function builder_pro_render_repeater(string $attrs, array $content, string $children, array $context): string
{
    $componentType = (string)($content['component_type'] ?? '');
    if ($componentType !== '') {
        $component = builder_pro_render_component_by_type($componentType, $content, $context);
        if ($component !== '') {
            return '<div' . $attrs . '>' . $component . '</div>';
        }
    }

    return '<div' . $attrs . '>' . $children . '</div>';
}

function builder_pro_render_pricing_card(string $attrs, array $content, array $context): string
{
    $name = builder_pro_content_text($content, 'name', $context, 'Plan');
    $price = builder_pro_content_text($content, 'price', $context, 'Manual');
    $features = is_array($content['features'] ?? null) ? $content['features'] : [];
    $html = '<article' . $attrs . '><h3>' . builder_pro_inline_text($context, 'name', $name) . '</h3><strong' . builder_pro_inline_field_attrs($context, 'price') . '>' . builder_pro_escape($price) . '</strong><ul>';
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

    return '<div' . $attrs . '>' . builder_pro_render_faq_component($items, $context) . '</div>';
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
    return '<div' . $attrs . '>' . builder_pro_render_code_snippet_component($content) . '</div>';
}

function builder_pro_content_text(array $content, string $key, array $context, string $fallback = ''): string
{
    $rawValue = $content[$key] ?? $fallback;
    $value = is_array($rawValue) || is_object($rawValue) ? $fallback : (string)$rawValue;
    if (isset($content['dynamic_tag']) && is_string($content['dynamic_tag']) && $value === '') {
        $value = '{{' . trim($content['dynamic_tag'], '{} ') . '}}';
    }

    return builder_pro_resolve_dynamic_tags($value, $context);
}

function builder_pro_collect_element_css(array $element, string $idClass, array &$state): void
{
    $settings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
    $style = is_array($settings['style'] ?? null) ? $settings['style'] : [];
    if (($element['type'] ?? '') === 'image') {
        foreach (['background_image', 'background_size', 'background_position', 'background_repeat'] as $imageBackgroundProperty) {
            unset($style[$imageBackgroundProperty]);
        }
    }
    $declarations = builder_pro_css_declarations($style, $settings['advanced'] ?? []);
    if ($declarations !== '') {
        $state['css_rules'][] = '.sbp-rendered-page .sbp-el.' . $idClass . '{' . $declarations . '}';
    }

    $responsive = is_array($settings['responsive'] ?? null) ? $settings['responsive'] : [];
    foreach ($responsive as $breakpoint => $override) {
        if (!is_array($override) || !in_array($breakpoint, array_keys(builder_pro_breakpoints()), true)) {
            continue;
        }
        $responsiveStyle = is_array($override['style'] ?? null) ? $override['style'] : [];
        if (($element['type'] ?? '') === 'image') {
            foreach (['background_image', 'background_size', 'background_position', 'background_repeat'] as $imageBackgroundProperty) {
                unset($responsiveStyle[$imageBackgroundProperty]);
            }
        }
        $responsiveDeclarations = builder_pro_css_declarations($responsiveStyle, $override['advanced'] ?? []);
        if ($responsiveDeclarations !== '') {
            $state['media_rules'][$breakpoint][] = '.sbp-rendered-page .sbp-el.' . $idClass . '{' . $responsiveDeclarations . '}';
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
        'height' => ['height:' . $value . ';'],
        'aspect_ratio' => ['aspect-ratio:' . $value . ';'],
        'grid_template_columns' => ['grid-template-columns:' . $value . ';'],
        'color' => ['color:' . $value . ';'],
        'text_align' => ['text-align:' . $value . ';'],
        'text_transform' => ['text-transform:' . $value . ';'],
        'background_color' => ['background-color:' . $value . ';'],
        'background_image' => is_string($value) && builder_pro_validate_media_path($value) ? ['background-image:url("' . builder_pro_escape_attr($value) . '");'] : [],
        'background_size' => ['background-size:' . $value . ';'],
        'background_position' => ['background-position:' . $value . ';'],
        'background_repeat' => ['background-repeat:' . $value . ';'],
        'object_fit' => ['object-fit:' . $value . ';'],
        'radius' => ['border-radius:' . $value . ';'],
        'border_radius' => ['border-radius:' . $value . ';'],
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
    if (($value['preset'] ?? '') === 'medium') {
        return ['box-shadow:0 24px 64px rgba(0,0,0,0.32);'];
    }
    if (($value['preset'] ?? '') === 'deep') {
        return ['box-shadow:0 28px 80px rgba(0,0,0,0.38);'];
    }
    if (($value['preset'] ?? '') === 'red_glow') {
        return ['box-shadow:0 0 0 1px rgba(255,37,37,0.22),0 22px 70px rgba(255,37,37,0.26);'];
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
        if ($property === 'margin' && builder_pro_is_safe_length_or_auto($value)) {
            $css[] = $property . ':' . $value . ';';
        } elseif ($property === 'padding' && builder_pro_is_safe_length($value)) {
            $css[] = $property . ':' . $value . ';';
        } elseif (is_array($value)) {
            foreach (['top', 'right', 'bottom', 'left'] as $side) {
                $valid = $property === 'margin' ? builder_pro_is_safe_length_or_auto($value[$side] ?? null) : builder_pro_is_safe_length($value[$side] ?? null);
                if (isset($value[$side]) && $valid) {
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
