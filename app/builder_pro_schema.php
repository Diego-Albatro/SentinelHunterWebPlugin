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
        'section',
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
        'form',
        'pricing_card',
        'faq',
        'testimonial',
        'code_snippet',
        'dynamic_text',
        'repeater',
    ];
}

function builder_pro_container_element_types(): array
{
    return [
        'page',
        'section',
        'container',
        'grid',
        'column',
        'nav',
        'form',
        'repeater',
    ];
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
        'grid_template_columns' => 'grid-template',
        'color' => 'color',
        'background_color' => 'color',
        'typography' => 'typography',
        'border' => 'border',
        'shadow' => 'shadow',
        'radius' => 'length',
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

    if (!in_array($type, builder_pro_container_element_types(), true)) {
        $element['children'] = [];
    }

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
