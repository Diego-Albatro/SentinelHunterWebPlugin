<?php
declare(strict_types=1);

function builder_pro_schema_version(): string
{
    return '1.0';
}

function builder_pro_allowed_element_types(): array
{
    return [
        'page',
        'global_header',
        'header',
        'logo',
        'section',
        'page_content',
        'container',
        'grid',
        'column',
        'heading',
        'text',
        'image',
        'button',
        'link',
        'icon',
        'nav',
        'nav_item',
        'form',
        'pricing_card',
        'faq',
        'testimonial',
        'code_snippet',
        'dynamic_text',
        'repeater',
        'global_footer',
        'footer',
        'footer_column',
        'footer_nav',
        'social_link',
    ];
}

function builder_pro_container_element_types(): array
{
    return [
        'page',
        'global_header',
        'header',
        'section',
        'page_content',
        'container',
        'grid',
        'column',
        'nav',
        'footer_nav',
        'form',
        'repeater',
        'global_footer',
        'footer',
        'footer_column',
    ];
}

function builder_pro_allowed_child_types(string $parentType): array
{
    $rules = [
        'page' => ['global_header', 'page_content', 'global_footer', 'section', 'container'],
        'global_header' => ['header', 'container'],
        'header' => ['logo', 'nav', 'button', 'link', 'container'],
        'nav' => ['nav_item'],
        'page_content' => ['section', 'container'],
        'section' => ['container', 'grid', 'column', 'heading', 'text', 'image', 'button', 'link', 'icon', 'form', 'pricing_card', 'faq', 'testimonial', 'code_snippet', 'dynamic_text', 'repeater'],
        'container' => ['container', 'grid', 'column', 'heading', 'text', 'image', 'button', 'link', 'icon', 'form', 'pricing_card', 'faq', 'testimonial', 'code_snippet', 'dynamic_text', 'repeater'],
        'grid' => ['column', 'container', 'heading', 'text', 'image', 'button', 'link', 'pricing_card', 'faq', 'testimonial', 'code_snippet', 'dynamic_text', 'repeater'],
        'column' => ['container', 'grid', 'heading', 'text', 'image', 'button', 'link', 'icon', 'form', 'pricing_card', 'faq', 'testimonial', 'code_snippet', 'dynamic_text', 'repeater'],
        'form' => ['heading', 'text', 'button'],
        'repeater' => ['heading', 'text', 'image', 'button', 'pricing_card', 'faq', 'testimonial', 'code_snippet'],
        'global_footer' => ['footer', 'container'],
        'footer' => ['footer_column', 'footer_nav', 'logo', 'text', 'button', 'link', 'social_link', 'container'],
        'footer_column' => ['heading', 'text', 'link', 'button', 'footer_nav', 'social_link', 'logo'],
        'footer_nav' => ['nav_item', 'link', 'social_link'],
    ];

    return $rules[$parentType] ?? [];
}

function builder_pro_can_contain_child(string $parentType, string $childType): bool
{
    return in_array($childType, builder_pro_allowed_child_types($parentType), true);
}

function builder_pro_allowed_dynamic_tags(): array
{
    return [
        'site.name',
        'site.tagline',
        'page.title',
        'page.slug',
        'user.email',
        'license.plan',
        'date.year',
        'date.today',
    ];
}

function builder_pro_allowed_style_properties(): array
{
    return [
        'display' => ['block', 'inline-block', 'flex', 'grid', 'none'],
        'flex_direction' => ['row', 'row-reverse', 'column', 'column-reverse'],
        'justify_content' => ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'],
        'align_items' => ['stretch', 'flex-start', 'center', 'flex-end', 'baseline'],
        'gap' => 'length',
        'width' => 'length-or-auto',
        'max_width' => 'length-or-auto',
        'height' => 'length-or-auto',
        'aspect_ratio' => 'aspect-ratio',
        'grid_template_columns' => 'grid-template',
        'color' => 'color',
        'text_align' => ['left', 'center', 'right'],
        'text_transform' => ['none', 'uppercase', 'lowercase', 'capitalize'],
        'background_color' => 'color',
        'background_image' => 'media-path',
        'background_size' => 'background-size',
        'background_position' => 'background-position',
        'background_repeat' => ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'],
        'object_fit' => ['cover', 'contain', 'fill', 'none', 'scale-down'],
        'typography' => 'typography',
        'border' => 'border',
        'shadow' => 'shadow',
        'radius' => 'length',
        'border_radius' => 'length',
    ];
}

function builder_pro_breakpoints(): array
{
    return [
        'desktop' => ['label' => 'Desktop', 'min_width' => 1025],
        'tablet' => ['label' => 'Tablet', 'min_width' => 681, 'max_width' => 1024],
        'mobile' => ['label' => 'Mobile', 'max_width' => 680],
    ];
}

function builder_pro_default_page_schema(): array
{
    return [
        'schema_version' => builder_pro_schema_version(),
        'page' => [
            'slug' => 'home',
            'title' => 'Home',
            'status' => 'draft',
        ],
        'globals' => [
            'header_id' => null,
            'footer_id' => null,
            'theme_tokens' => [
                'primary_color' => '#ff2525',
                'background_color' => '#050505',
                'surface_color' => '#111111',
                'text_color' => '#ffffff',
            ],
        ],
        'breakpoints' => builder_pro_breakpoints(),
        'tree' => builder_pro_default_element('page'),
    ];
}

function builder_pro_default_element(string $type): array
{
    if (!in_array($type, builder_pro_allowed_element_types(), true)) {
        throw new InvalidArgumentException('Unknown Builder Pro element type.');
    }

    $element = [
        'id' => builder_pro_generate_element_id($type),
        'type' => $type,
        'name' => ucwords(str_replace('_', ' ', $type)),
        'children' => [],
        'settings' => [
            'content' => [],
            'style' => [],
            'advanced' => [],
            'responsive' => [],
        ],
    ];

    $element = builder_pro_apply_default_element_content($element);

    if (!in_array($type, builder_pro_container_element_types(), true)) {
        $element['children'] = [];
    }

    return $element;
}

function builder_pro_apply_default_element_content(array $element): array
{
    $type = (string)($element['type'] ?? '');
    $element['settings'] = is_array($element['settings'] ?? null) ? $element['settings'] : [];
    foreach (['content', 'style', 'advanced', 'responsive'] as $group) {
        $element['settings'][$group] = is_array($element['settings'][$group] ?? null) ? $element['settings'][$group] : [];
    }

    match ($type) {
        'section' => [
            $element['settings']['style'] = array_merge(['display' => 'block'], $element['settings']['style']),
            $element['settings']['advanced']['padding'] = ['top' => '72px', 'right' => '24px', 'bottom' => '72px', 'left' => '24px'],
        ],
        'container' => [
            $element['settings']['style'] = array_merge(['display' => 'flex', 'flex_direction' => 'column', 'gap' => '18px'], $element['settings']['style']),
            $element['settings']['advanced']['padding'] = $element['settings']['advanced']['padding'] ?? '24px',
        ],
        'grid' => [
            $element['settings']['style'] = array_merge(['display' => 'grid', 'grid_template_columns' => 'repeat(2, minmax(0, 1fr))', 'gap' => '18px'], $element['settings']['style']),
            $element['settings']['advanced']['padding'] = $element['settings']['advanced']['padding'] ?? '18px',
        ],
        'column' => [
            $element['settings']['style'] = array_merge(['display' => 'flex', 'flex_direction' => 'column', 'gap' => '14px'], $element['settings']['style']),
            $element['settings']['advanced']['padding'] = $element['settings']['advanced']['padding'] ?? '18px',
        ],
        'heading' => [
            $element['settings']['content']['text'] = 'New Heading',
            $element['settings']['style'] = array_merge(['color' => '#ffffff', 'typography' => ['size' => '42px', 'weight' => '800', 'line_height' => '1.12em']], $element['settings']['style']),
            $element['settings']['advanced']['margin'] = $element['settings']['advanced']['margin'] ?? '0px',
        ],
        'text' => [
            $element['settings']['content']['text'] = 'Add your paragraph text here.',
            $element['settings']['style'] = array_merge(['color' => '#d7d7d7', 'typography' => ['size' => '18px', 'line_height' => '1.65em']], $element['settings']['style']),
            $element['settings']['advanced']['margin'] = $element['settings']['advanced']['margin'] ?? '0px',
        ],
        'image' => [
            $element['settings']['content'] = array_merge(['image_path' => '', 'alt_text' => 'Builder image'], $element['settings']['content']),
            $element['settings']['style'] = array_merge(['width' => '100%', 'max_width' => '720px', 'height' => '280px', 'object_fit' => 'cover', 'border_radius' => '18px'], $element['settings']['style']),
        ],
        'button' => [
            $element['settings']['content'] = array_merge(['button_text' => 'Button', 'button_url' => '#'], $element['settings']['content']),
            $element['settings']['style'] = array_merge(['display' => 'inline-block', 'background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px'], $element['settings']['style']),
        ],
        'link' => $element['settings']['content'] = array_merge(['text' => 'Link', 'url' => '#'], $element['settings']['content']),
        'pricing_card' => [
            $element['settings']['content'] = array_merge(['name' => 'Starter Plan', 'price' => 'Manual', 'features' => ['Feature one', 'Feature two', 'Feature three'], 'button_text' => 'Choose plan', 'button_url' => '#'], $element['settings']['content']),
            $element['settings']['style'] = array_merge(['radius' => '18px'], $element['settings']['style']),
        ],
        'faq' => $element['settings']['content'] = array_merge(['items' => [['question' => 'New question?', 'answer' => 'Add the answer here.'], ['question' => 'Can this be customized?', 'answer' => 'Yes. Edit the FAQ content from the sidebar or JSON tab.']]], $element['settings']['content']),
        'code_snippet' => $element['settings']['content'] = array_merge(['label' => 'Example', 'code' => 'curl https://example.test'], $element['settings']['content']),
        'repeater' => $element['settings']['content'] = array_merge(['component_type' => 'feature_grid', 'items' => [['title' => 'New card', 'body' => 'Describe this card.'], ['title' => 'Second card', 'body' => 'Add another starter feature.'], ['title' => 'Third card', 'body' => 'Round out the grid.']]], $element['settings']['content']),
        default => null,
    };

    return $element;
}

function builder_pro_generate_element_id(string $type): string
{
    $prefix = preg_replace('/[^a-z0-9_]/', '_', strtolower($type)) ?: 'element';
    try {
        return $prefix . '_' . bin2hex(random_bytes(4));
    } catch (Throwable) {
        return $prefix . '_' . substr(hash('sha256', $type . microtime(true)), 0, 8);
    }
}

function builder_pro_generate_node_id(string $type): string
{
    return builder_pro_generate_element_id($type);
}

function builder_pro_sample_page(): array
{
    return [
        'schema_version' => builder_pro_schema_version(),
        'page' => [
            'slug' => 'home',
            'title' => 'SentinelHunter Security Scanner',
            'status' => 'draft',
        ],
        'globals' => [
            'header_id' => 'global_header_main',
            'footer_id' => 'global_footer_main',
            'theme_tokens' => [
                'primary_color' => '#ff2525',
                'background_color' => '#050505',
                'surface_color' => '#111111',
                'text_color' => '#ffffff',
            ],
        ],
        'breakpoints' => builder_pro_breakpoints(),
        'tree' => [
            'id' => 'page_home',
            'type' => 'page',
            'name' => 'Home Page',
            'settings' => [
                'content' => [],
                'style' => ['display' => 'block', 'background_color' => '#050505'],
                'advanced' => ['custom_classes' => ['builder-page']],
                'responsive' => [],
            ],
            'children' => [
                [
                    'id' => 'section_hero',
                    'type' => 'section',
                    'name' => 'Hero',
                    'settings' => [
                        'content' => [],
                        'style' => [
                            'display' => 'flex',
                            'flex_direction' => 'column',
                            'gap' => '24px',
                            'background_color' => '#050505',
                        ],
                        'advanced' => [
                            'padding' => ['top' => '96px', 'right' => '24px', 'bottom' => '72px', 'left' => '24px'],
                            'anchor_id' => 'home-hero',
                        ],
                        'responsive' => [
                            'mobile' => [
                                'style' => ['gap' => '18px'],
                                'advanced' => ['padding' => ['top' => '72px', 'right' => '18px', 'bottom' => '56px', 'left' => '18px']],
                            ],
                        ],
                    ],
                    'children' => [
                        [
                            'id' => 'container_hero_inner',
                            'type' => 'container',
                            'name' => 'Hero Inner',
                            'settings' => [
                                'content' => [],
                                'style' => [
                                    'display' => 'grid',
                                    'grid_template_columns' => 'repeat(2, minmax(0, 1fr))',
                                    'gap' => '32px',
                                    'align_items' => 'center',
                                ],
                                'advanced' => ['custom_classes' => ['container']],
                                'responsive' => [
                                    'mobile' => [
                                        'style' => ['grid_template_columns' => '1fr'],
                                    ],
                                ],
                            ],
                            'children' => [
                                [
                                    'id' => 'column_hero_copy',
                                    'type' => 'column',
                                    'name' => 'Hero Copy',
                                    'settings' => [
                                        'content' => [],
                                        'style' => ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '16px'],
                                        'advanced' => [],
                                        'responsive' => [],
                                    ],
                                    'children' => [
                                        [
                                            'id' => 'heading_hero_title',
                                            'type' => 'heading',
                                            'name' => 'Hero Heading',
                                            'settings' => [
                                                'content' => ['text' => 'Secure. Detect. Respond with {{site.name}}.'],
                                                'style' => ['color' => '#ffffff', 'typography' => ['weight' => '800', 'size' => '64px']],
                                                'advanced' => [],
                                                'responsive' => [
                                                    'mobile' => ['style' => ['typography' => ['size' => '42px']]],
                                                ],
                                            ],
                                            'children' => [],
                                        ],
                                        [
                                            'id' => 'text_hero_body',
                                            'type' => 'text',
                                            'name' => 'Hero Body',
                                            'settings' => [
                                                'content' => ['text' => 'Run authorized security reviews with API, JavaScript, parameter, and Auth/BOLA readiness coverage.'],
                                                'style' => ['color' => '#d7d7d7'],
                                                'advanced' => [],
                                                'responsive' => [],
                                            ],
                                            'children' => [],
                                        ],
                                        [
                                            'id' => 'button_hero_cta',
                                            'type' => 'button',
                                            'name' => 'Primary CTA',
                                            'settings' => [
                                                'content' => ['button_text' => 'Start Pilot Review', 'button_url' => '/pilot-review.php'],
                                                'style' => ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px'],
                                                'advanced' => [],
                                                'responsive' => [],
                                            ],
                                            'children' => [],
                                        ],
                                    ],
                                ],
                                [
                                    'id' => 'column_hero_media',
                                    'type' => 'column',
                                    'name' => 'Hero Media',
                                    'settings' => [
                                        'content' => [],
                                        'style' => ['display' => 'flex', 'justify_content' => 'center', 'align_items' => 'center'],
                                        'advanced' => [],
                                        'responsive' => [],
                                    ],
                                    'children' => [
                                        [
                                            'id' => 'image_hero_visual',
                                            'type' => 'image',
                                            'name' => 'Hero Visual',
                                            'settings' => [
                                                'content' => ['image_path' => '/assets/img/sentinel-shield.webp', 'alt_text' => 'SentinelHunter shield visual'],
                                                'style' => ['radius' => '24px', 'shadow' => ['preset' => 'glow']],
                                                'advanced' => [],
                                                'responsive' => [],
                                            ],
                                            'children' => [],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'section_faq',
                    'type' => 'section',
                    'name' => 'FAQ',
                    'settings' => [
                        'content' => [],
                        'style' => ['display' => 'grid', 'gap' => '18px'],
                        'advanced' => ['padding' => ['top' => '64px', 'right' => '24px', 'bottom' => '64px', 'left' => '24px']],
                        'responsive' => [],
                    ],
                    'children' => [
                        [
                            'id' => 'faq_license',
                            'type' => 'faq',
                            'name' => 'License FAQ',
                            'settings' => [
                                'content' => [
                                    'items' => [
                                        ['question' => 'How do I set my license?', 'answer' => 'Use the license portal key provided after approval.'],
                                    ],
                                ],
                                'style' => ['radius' => '14px'],
                                'advanced' => [],
                                'responsive' => [],
                            ],
                            'children' => [],
                        ],
                    ],
                ],
            ],
        ],
    ];
}
