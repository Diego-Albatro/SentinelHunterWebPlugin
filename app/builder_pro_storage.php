<?php
declare(strict_types=1);

require_once __DIR__ . '/builder_pro_validator.php';

function builder_pro_normalize_slug(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug) ?: '';
    $slug = trim($slug, '_-');
    $slug = substr($slug, 0, 100);

    return $slug !== '' ? $slug : 'home';
}

function builder_pro_table_available(): bool
{
    static $available = null;
    if (is_bool($available)) {
        return $available;
    }

    try {
        $stmt = db()->query("SHOW TABLES LIKE 'builder_pages'");
        $available = (bool)$stmt->fetchColumn();
    } catch (Throwable) {
        $available = false;
    }

    return $available;
}

function builder_pro_known_page_slugs(): array
{
    return [
        'home',
        'product',
        'pricing',
        'pilot_review',
        'docs',
        'contact',
        'login',
        'register',
        'dashboard',
    ];
}

function builder_pro_page_title(string $slug): string
{
    $slug = builder_pro_normalize_slug($slug);
    $titles = [
        'home' => 'Home',
        'product' => 'Product',
        'pricing' => 'Pricing',
        'pilot_review' => 'Pilot Review',
        'docs' => 'Docs',
        'contact' => 'Contact',
        'login' => 'Login',
        'register' => 'Register',
        'dashboard' => 'Dashboard',
    ];

    return $titles[$slug] ?? ucwords(str_replace('_', ' ', $slug));
}

function builder_pro_page_seed_copy(string $slug): array
{
    $title = builder_pro_page_title($slug);
    $copy = [
        'home' => [
            'heading' => 'Secure. Detect. Respond with SentinelHunter.',
            'body' => 'Run authorized security reviews with API, JavaScript, parameter, and Auth/BOLA readiness coverage.',
            'button_text' => 'Start Pilot Review',
            'button_url' => '/pilot-review.php',
            'faq_question' => 'What does SentinelHunter review?',
            'faq_answer' => 'SentinelHunter reviews authorized targets for vulnerability discovery, API exposure, JavaScript discovery, and client-ready reporting.',
        ],
        'product' => [
            'heading' => 'One Platform. Total Security Visibility.',
            'body' => 'Map API routes, JavaScript discoveries, parameters, and Auth/BOLA readiness from one license-backed security review product.',
            'button_text' => 'Explore Product',
            'button_url' => '/product.php',
            'faq_question' => 'What does the product include?',
            'faq_answer' => 'The product combines discovery workflows, false-positive gating, and report-ready evidence for authorized security reviews.',
        ],
        'pricing' => [
            'heading' => 'Simple Pricing. Serious Security.',
            'body' => 'Start with a pilot security review, then expand into deeper SentinelHunter coverage as your authorized scope grows.',
            'button_text' => 'View Pilot Pricing',
            'button_url' => '/pricing.php',
            'faq_question' => 'Is checkout automated?',
            'faq_answer' => 'Pilot pricing is handled manually while SentinelHunter validates scope, authorization, and reporting needs.',
        ],
        'pilot_review' => [
            'heading' => 'Pilot Security Review for Authorized Targets.',
            'body' => 'Kick off a focused security review covering discovery, Auth/BOLA readiness, and client-ready reporting.',
            'button_text' => 'Request Pilot Review',
            'button_url' => '/pilot-review.php',
            'faq_question' => 'Who can request a pilot?',
            'faq_answer' => 'Only authorized owners or representatives of the target should request a SentinelHunter pilot review.',
        ],
        'docs' => [
            'heading' => 'Documentation for Secure Review Workflows.',
            'body' => 'Give clients and operators clear guidance for license-backed scans, API verification, and reporting workflows.',
            'button_text' => 'Read Docs',
            'button_url' => '/docs.php',
            'faq_question' => 'What should docs explain?',
            'faq_answer' => 'Docs should explain setup, authorized use, license expectations, scan preparation, and report delivery.',
        ],
        'contact' => [
            'heading' => 'Talk to SentinelHunter.',
            'body' => 'Reach out for pilot security review scoping, product questions, or client-ready reporting support.',
            'button_text' => 'Contact Team',
            'button_url' => '/contact.php',
            'faq_question' => 'What should I include?',
            'faq_answer' => 'Include the authorized target, review goals, timeline, and preferred contact details.',
        ],
        'login' => [
            'heading' => 'Welcome Back to the License Portal.',
            'body' => 'Access your SentinelHunter customer dashboard, pilot requests, and license-backed product resources.',
            'button_text' => 'Sign In',
            'button_url' => '/login.php',
            'faq_question' => 'Who can log in?',
            'faq_answer' => 'Approved customers can sign in to access dashboard and license portal features.',
        ],
        'register' => [
            'heading' => 'Create Your SentinelHunter Account.',
            'body' => 'Register to request pilot reviews and manage your customer license portal access.',
            'button_text' => 'Register',
            'button_url' => '/register.php',
            'faq_question' => 'What happens after registration?',
            'faq_answer' => 'Your account can be used for customer dashboard access and SentinelHunter pilot intake workflows.',
        ],
        'dashboard' => [
            'heading' => 'Customer Dashboard Overview.',
            'body' => 'Track pilot requests, license portal activity, and SentinelHunter review status in one customer area.',
            'button_text' => 'Open Dashboard',
            'button_url' => '/dashboard.php',
            'faq_question' => 'What is shown in the dashboard?',
            'faq_answer' => 'The dashboard summarizes customer requests, available actions, and license portal context.',
        ],
    ];

    return $copy[$slug] ?? [
        'heading' => $title . ' Builder Pro Page',
        'body' => 'Edit this Builder Pro page to create a SentinelHunter experience for this route.',
        'button_text' => 'Edit Page',
        'button_url' => '/' . $slug . '.php',
        'faq_question' => 'What is this page?',
        'faq_answer' => 'This is a Builder Pro starter page for ' . $title . '.',
    ];
}

function builder_pro_seed_page_json(string $slug): array
{
    $slug = builder_pro_normalize_slug($slug);
    $title = builder_pro_page_title($slug);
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

    return [
        'schema_version' => builder_pro_schema_version(),
        'page' => [
            'slug' => $slug,
            'title' => 'SentinelHunter ' . $title,
            'status' => 'draft',
        ],
        'globals' => [
            'header_id' => 'global_header_' . $slug,
            'footer_id' => 'global_footer_' . $slug,
            'theme_tokens' => [
                'primary_color' => '#ff2525',
                'background_color' => '#050505',
                'surface_color' => '#111111',
                'text_color' => '#ffffff',
            ],
            'source' => [
                'type' => 'builder_seed',
                'label' => 'Seeded Builder Page',
            ],
        ],
        'breakpoints' => builder_pro_breakpoints(),
        'tree' => $make(
            'page',
            $title . ' Page',
            [],
            ['display' => 'block', 'background_color' => '#050505'],
            ['custom_classes' => ['builder-page']],
            [
                builder_pro_seed_global_header($make),
                $make(
                    'page_content',
                    'Page Content',
                    [],
                    ['display' => 'block', 'background_color' => '#050505'],
                    ['custom_classes' => ['sbp-page-content']],
                    builder_pro_seed_page_sections($slug, $make)
                ),
                builder_pro_seed_global_footer($make),
            ]
        ),
    ];
}

function builder_pro_seed_element(
    string $slug,
    int &$counter,
    string $type,
    string $name,
    array $content = [],
    array $style = [],
    array $advanced = [],
    array $children = [],
    array $responsive = []
): array {
    $counter++;
    $safeType = preg_replace('/[^a-z0-9_]/', '_', strtolower($type)) ?: 'element';

    return [
        'id' => $safeType . '_' . $slug . '_' . $counter,
        'type' => $type,
        'name' => $name,
        'settings' => [
            'content' => $content,
            'style' => $style,
            'advanced' => $advanced,
            'responsive' => $responsive,
        ],
        'children' => $children,
    ];
}

function builder_pro_public_path_for_slug(string $slug): string
{
    return match (builder_pro_normalize_slug($slug)) {
        'home' => '/',
        'pilot_review' => '/pilot-review.php',
        'product' => '/product.php',
        'pricing' => '/pricing.php',
        'docs' => '/docs.php',
        'contact' => '/contact.php',
        'login' => '/login.php',
        'register' => '/register.php',
        'dashboard' => '/dashboard.php',
        default => '/' . builder_pro_normalize_slug($slug) . '.php',
    };
}

function builder_pro_seed_global_header(callable $make): array
{
    $navItems = [];
    foreach ([
        'Home' => '/',
        'Product' => '/product.php',
        'Pricing' => '/pricing.php',
        'Pilot Review' => '/pilot-review.php',
        'Docs' => '/docs.php',
        'Contact' => '/contact.php',
    ] as $label => $url) {
        $navItems[] = $make('nav_item', 'Nav Item: ' . $label, ['text' => $label, 'url' => $url], ['color' => '#f5f5f5']);
    }

    return $make(
        'global_header',
        'Global Header',
        [],
        ['display' => 'block', 'background_color' => '#070707'],
        ['custom_classes' => ['sbp-site-header-frame']],
        [
            $make(
                'header',
                'Header',
                [],
                [
                    'display' => 'flex',
                    'justify_content' => 'space-between',
                    'align_items' => 'center',
                    'gap' => '24px',
                    'background_color' => '#070707',
                ],
                [
                    'padding' => ['top' => '18px', 'right' => '28px', 'bottom' => '18px', 'left' => '28px'],
                    'custom_classes' => ['container', 'sbp-site-header'],
                ],
                [
                    $make(
                        'logo',
                        'Logo',
                        ['text' => 'SentinelHunter', 'tagline' => 'Authorized security review platform', 'url' => '/'],
                        ['color' => '#ffffff']
                    ),
                    $make(
                        'nav',
                        'Primary Navigation',
                        [],
                        ['display' => 'flex', 'align_items' => 'center', 'gap' => '18px'],
                        ['custom_classes' => ['sbp-primary-nav']],
                        $navItems
                    ),
                    $make(
                        'button',
                        'Header CTA Button',
                        ['button_text' => 'Start Pilot Review', 'button_url' => '/pilot-review.php'],
                        ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px']
                    ),
                ],
                [
                    'mobile' => [
                        'style' => ['flex_direction' => 'column', 'align_items' => 'stretch', 'gap' => '16px'],
                    ],
                ]
            ),
        ]
    );
}

function builder_pro_seed_global_footer(callable $make): array
{
    return $make(
        'global_footer',
        'Global Footer',
        [],
        ['display' => 'block', 'background_color' => '#070707'],
        ['custom_classes' => ['sbp-site-footer-frame']],
        [
            $make(
                'footer',
                'Footer',
                [],
                [
                    'display' => 'grid',
                    'grid_template_columns' => '2fr repeat(3, minmax(0, 1fr))',
                    'gap' => '28px',
                    'background_color' => '#070707',
                    'color' => '#ffffff',
                ],
                [
                    'padding' => ['top' => '56px', 'right' => '28px', 'bottom' => '42px', 'left' => '28px'],
                    'custom_classes' => ['container', 'sbp-site-footer'],
                ],
                [
                    $make('footer_column', 'Footer Brand', [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '12px'], [], [
                        $make('logo', 'Footer Logo', ['text' => 'SentinelHunter', 'tagline' => 'Raw PHP security portal', 'url' => '/'], ['color' => '#ffffff']),
                        $make('text', 'Footer Description', ['text' => 'SentinelHunter helps teams scope, run, and document authorized security reviews with license-backed workflows.'], ['color' => '#d7d7d7']),
                        $make('text', 'Copyright Text', ['text' => '(c) {{date.year}} SentinelHunter. All rights reserved.'], ['color' => '#aaaab5']),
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
                        $make('text', 'Footer CTA Text', ['text' => 'Start with a focused pilot before expanding coverage.'], ['color' => '#d7d7d7']),
                        $make('button', 'Footer CTA Button', ['button_text' => 'Contact SentinelHunter', 'button_url' => '/contact.php'], ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px']),
                    ]),
                ],
                [
                    'mobile' => [
                        'style' => ['grid_template_columns' => '1fr'],
                    ],
                ]
            ),
        ]
    );
}

function builder_pro_seed_page_sections(string $slug, callable $make): array
{
    return match ($slug) {
        'product' => builder_pro_seed_product_sections($make),
        'pricing' => builder_pro_seed_pricing_sections($make),
        'pilot_review' => builder_pro_seed_pilot_review_sections($make),
        'docs' => builder_pro_seed_docs_sections($make),
        'contact' => builder_pro_seed_contact_sections($make),
        'login' => builder_pro_seed_simple_portal_sections($make, 'Login', 'Welcome Back to the License Portal.', 'Access your SentinelHunter customer dashboard and license-backed product resources.', 'Sign In', '/login.php'),
        'register' => builder_pro_seed_simple_portal_sections($make, 'Register', 'Create Your SentinelHunter Account.', 'Register to request pilot reviews and manage customer license portal access.', 'Register', '/register.php'),
        'dashboard' => builder_pro_seed_simple_portal_sections($make, 'Dashboard', 'Customer Dashboard Overview.', 'Track pilot requests, license portal activity, and SentinelHunter review status in one customer area.', 'Open Dashboard', '/dashboard.php'),
        default => builder_pro_seed_home_sections($make),
    };
}

function builder_pro_seed_section(callable $make, string $name, string $anchor, array $children, string $background = '#050505'): array
{
    return $make(
        'section',
        $name,
        [],
        ['display' => 'grid', 'gap' => '26px', 'background_color' => $background],
        [
            'padding' => ['top' => '72px', 'right' => '24px', 'bottom' => '72px', 'left' => '24px'],
            'anchor_id' => $anchor,
            'custom_classes' => ['sbp-page-section'],
        ],
        [
            $make('container', $name . ' Inner', [], ['display' => 'grid', 'gap' => '24px'], ['custom_classes' => ['container']], $children),
        ]
    );
}

function builder_pro_seed_intro(callable $make, string $name, string $anchor, string $heading, string $body, string $buttonText, string $buttonUrl): array
{
    return builder_pro_seed_section($make, $name, $anchor, [
        $make('text', $name . ' Eyebrow', ['text' => 'SentinelHunter'], ['color' => '#ff6b6b', 'typography' => ['weight' => '800']]),
        $make('heading', $name . ' Heading', ['text' => $heading, 'level' => 1], ['color' => '#ffffff', 'typography' => ['size' => '58px', 'weight' => '800', 'line_height' => '1.02em']]),
        $make('text', $name . ' Body', ['text' => $body], ['color' => '#d7d7d7', 'typography' => ['size' => '18px', 'line_height' => '1.65em']]),
        $make('button', $name . ' Button', ['button_text' => $buttonText, 'button_url' => $buttonUrl], ['background_color' => '#ff2525', 'color' => '#ffffff', 'radius' => '10px']),
    ]);
}

function builder_pro_seed_card_grid(callable $make, string $name, string $anchor, array $cards): array
{
    $columns = [];
    foreach ($cards as $card) {
        $columns[] = $make('column', (string)$card[0], [], ['display' => 'flex', 'flex_direction' => 'column', 'gap' => '12px', 'background_color' => '#111111', 'radius' => '18px'], ['padding' => '22px', 'custom_classes' => ['sbp-card']], [
            $make('heading', (string)$card[0] . ' Title', ['text' => (string)$card[0], 'level' => 3], ['color' => '#ffffff', 'typography' => ['size' => '22px', 'weight' => '800']]),
            $make('text', (string)$card[0] . ' Text', ['text' => (string)$card[1]], ['color' => '#d7d7d7']),
        ]);
    }

    return builder_pro_seed_section($make, $name, $anchor, [
        $make('grid', $name . ' Grid', [], ['display' => 'grid', 'grid_template_columns' => 'repeat(3, minmax(0, 1fr))', 'gap' => '18px'], [], $columns, [
            'mobile' => ['style' => ['grid_template_columns' => '1fr']],
        ]),
    ]);
}

function builder_pro_seed_faq_section(callable $make, string $name, string $anchor, array $items): array
{
    return builder_pro_seed_section($make, $name, $anchor, [
        $make('heading', $name . ' Heading', ['text' => $name, 'level' => 2], ['color' => '#ffffff', 'typography' => ['size' => '36px', 'weight' => '800']]),
        $make('faq', $name . ' Items', ['items' => $items], ['radius' => '14px']),
    ], '#080808');
}

function builder_pro_seed_home_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Home Hero', 'home-hero', 'Secure. Detect. Respond with SentinelHunter.', 'Run authorized security reviews with API, JavaScript, parameter, and Auth/BOLA readiness coverage.', 'Start Pilot Review', '/pilot-review.php'),
        builder_pro_seed_card_grid($make, 'Metrics and Trust Badges', 'home-metrics', [
            ['24h Triage', 'Prioritize exposed APIs, parameters, and JavaScript discoveries quickly.'],
            ['Auth/BOLA Ready', 'Shape review evidence around authorization and object access risk.'],
            ['Report Focused', 'Turn findings into client-ready narratives and remediation notes.'],
        ]),
        builder_pro_seed_card_grid($make, 'Feature Grid', 'home-features', [
            ['API Discovery', 'Map endpoints, verbs, parameters, and response signals from authorized targets.'],
            ['JavaScript Review', 'Extract route hints, secrets exposure risks, and frontend API references.'],
            ['Evidence Packs', 'Bundle proof, impact, and recommended fixes for stakeholders.'],
        ]),
        builder_pro_seed_card_grid($make, 'Review Process Timeline', 'home-process', [
            ['Scope', 'Confirm authorized assets, test windows, and reporting expectations.'],
            ['Scan', 'Run license-backed discovery and focused manual review workflows.'],
            ['Deliver', 'Provide prioritized findings and next-step recommendations.'],
        ]),
        builder_pro_seed_intro($make, 'Home CTA', 'home-cta', 'Start with a focused SentinelHunter pilot.', 'Use the pilot review to validate scope, reporting fit, and security visibility before expanding.', 'Request Pilot Review', '/pilot-review.php'),
    ];
}

function builder_pro_seed_product_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Product Hero', 'product-hero', 'One platform for authorized security visibility.', 'SentinelHunter combines discovery, Auth/BOLA readiness, and client-ready reporting in a raw PHP license portal.', 'Explore Pilot Review', '/pilot-review.php'),
        builder_pro_seed_card_grid($make, 'Security Feature Grid', 'product-features', [
            ['Endpoint Intelligence', 'Capture API routes, methods, parameters, and response metadata.'],
            ['JavaScript Signal Mining', 'Find frontend references that expose hidden application paths.'],
            ['Risk Workflow', 'Move from discovery to validated issue narratives without losing context.'],
        ]),
        builder_pro_seed_card_grid($make, 'Security Workflow Section', 'product-workflow', [
            ['Discover', 'Collect assets and application signals inside authorized scope.'],
            ['Validate', 'Reduce noise and confirm meaningful security impact.'],
            ['Report', 'Prepare evidence, reproduction details, and remediation guidance.'],
        ]),
        builder_pro_seed_card_grid($make, 'Metrics Dashboard Section', 'product-metrics', [
            ['Coverage', 'Summarize reviewed endpoints, scripts, and parameters.'],
            ['Severity', 'Group findings by impact and response urgency.'],
            ['Progress', 'Track review phases from intake through delivery.'],
        ]),
        builder_pro_seed_faq_section($make, 'Product FAQ', 'product-faq', [
            ['question' => 'What does SentinelHunter include?', 'answer' => 'Discovery workflows, authorization-aware review support, and report-focused evidence collection.'],
            ['question' => 'Is this for authorized work only?', 'answer' => 'Yes. SentinelHunter content and workflows are intended for approved security review scopes.'],
        ]),
    ];
}

function builder_pro_seed_pricing_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Pricing Hero', 'pricing-hero', 'Simple pricing for serious security reviews.', 'Start with a pilot and expand SentinelHunter coverage as your authorized scope grows.', 'View Pilot Review', '/pilot-review.php'),
        builder_pro_seed_section($make, 'Pricing Matrix', 'pricing-matrix', [
            $make('grid', 'Pricing Cards', [], ['display' => 'grid', 'grid_template_columns' => 'repeat(3, minmax(0, 1fr))', 'gap' => '18px'], [], [
                $make('pricing_card', 'Pilot Plan', ['name' => 'Pilot Review', 'price' => 'Manual Scope', 'features' => ['Focused authorized review', 'Discovery summary', 'Client-ready report']], ['background_color' => '#111111', 'color' => '#ffffff', 'radius' => '18px'], ['padding' => '22px']),
                $make('pricing_card', 'Growth Plan', ['name' => 'Growth Coverage', 'price' => 'Custom', 'features' => ['Expanded assets', 'Workflow reporting', 'Review cadence']], ['background_color' => '#151515', 'color' => '#ffffff', 'radius' => '18px'], ['padding' => '22px']),
                $make('pricing_card', 'Team Plan', ['name' => 'Team Program', 'price' => 'Custom', 'features' => ['Multiple stakeholders', 'Priority reporting', 'Program roadmap']], ['background_color' => '#111111', 'color' => '#ffffff', 'radius' => '18px'], ['padding' => '22px']),
            ], ['mobile' => ['style' => ['grid_template_columns' => '1fr']]]),
        ]),
        builder_pro_seed_card_grid($make, 'Comparison Table', 'pricing-comparison', [
            ['Pilot', 'Best for a focused first review with scoped assets and clear reporting.'],
            ['Growth', 'Best for expanding coverage across more endpoints and teams.'],
            ['Program', 'Best for ongoing review planning and recurring visibility.'],
        ]),
        builder_pro_seed_faq_section($make, 'Pricing FAQ', 'pricing-faq', [
            ['question' => 'Is checkout automated?', 'answer' => 'Pilot pricing is handled manually while scope and authorization are confirmed.'],
            ['question' => 'Can coverage expand later?', 'answer' => 'Yes. SentinelHunter can grow from pilot review into broader security review coverage.'],
        ]),
        builder_pro_seed_intro($make, 'Pricing CTA', 'pricing-cta', 'Need help choosing a review scope?', 'Share your authorized target and reporting goals so SentinelHunter can suggest a practical starting point.', 'Contact SentinelHunter', '/contact.php'),
    ];
}

function builder_pro_seed_docs_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Docs Hero', 'docs-hero', 'Documentation for secure review workflows.', 'Give clients and operators clear guidance for license-backed scans, API verification, and reporting workflows.', 'Read Docs', '/docs.php'),
        builder_pro_seed_card_grid($make, 'Docs Resource Grid', 'docs-resources', [
            ['Getting Started', 'Prepare authorization, scope, and target details before review.'],
            ['API Review', 'Understand endpoint discovery, parameter handling, and evidence capture.'],
            ['Reporting', 'Use consistent remediation language and client-ready summaries.'],
        ]),
        builder_pro_seed_section($make, 'Code Snippet Panel', 'docs-code', [
            $make('heading', 'Code Snippet Heading', ['text' => 'License API sanity check', 'level' => 2], ['color' => '#ffffff', 'typography' => ['size' => '34px', 'weight' => '800']]),
            $make('code_snippet', 'Example Command', ['language' => 'bash', 'code' => 'curl -i https://api.example.com/license/activate.php'], ['background_color' => '#111111', 'color' => '#ffffff', 'radius' => '14px'], ['padding' => '18px']),
        ]),
        builder_pro_seed_intro($make, 'Docs Support CTA', 'docs-support', 'Need help preparing a review?', 'Contact SentinelHunter with your scope, test window, and reporting needs.', 'Contact Support', '/contact.php'),
    ];
}

function builder_pro_seed_contact_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Contact Hero', 'contact-hero', 'Talk to SentinelHunter.', 'Reach out for pilot security review scoping, product questions, or client-ready reporting support.', 'Send a Message', '/contact.php'),
        builder_pro_seed_card_grid($make, 'Contact CTA Panel', 'contact-panel', [
            ['Pilot Scope', 'Share authorized targets, timeline, and review goals.'],
            ['Product Questions', 'Ask how SentinelHunter fits your current security workflow.'],
            ['Support', 'Get help with documentation, portal access, or review preparation.'],
        ]),
        builder_pro_seed_intro($make, 'Contact Support Note', 'contact-support', 'Include authorization details up front.', 'A clear target owner, scope, and desired reporting outcome helps the team respond faster.', 'Request Pilot Review', '/pilot-review.php'),
    ];
}

function builder_pro_seed_pilot_review_sections(callable $make): array
{
    return [
        builder_pro_seed_intro($make, 'Pilot Review Hero', 'pilot-review-hero', 'Pilot security review for authorized targets.', 'Kick off a focused review covering discovery, Auth/BOLA readiness, and client-ready reporting.', 'Request Pilot Review', '/pilot-review.php'),
        builder_pro_seed_card_grid($make, 'Pilot Process Timeline', 'pilot-process', [
            ['Day 1: Scope', 'Confirm authorization, targets, and expected review boundaries.'],
            ['Day 2: Review', 'Run focused discovery and validate meaningful risk signals.'],
            ['Day 3: Report', 'Deliver prioritized evidence and practical recommendations.'],
        ]),
        builder_pro_seed_card_grid($make, 'Review Scope Section', 'pilot-scope', [
            ['APIs', 'Review endpoint exposure, parameters, and authorization assumptions.'],
            ['JavaScript', 'Inspect frontend references and route discovery signals.'],
            ['Reporting', 'Prepare concise findings with evidence and remediation guidance.'],
        ]),
        builder_pro_seed_intro($make, 'Pilot CTA', 'pilot-cta', 'Ready to validate your review workflow?', 'Use a pilot to prove value before committing to a broader SentinelHunter program.', 'Contact SentinelHunter', '/contact.php'),
    ];
}

function builder_pro_seed_simple_portal_sections(callable $make, string $name, string $heading, string $body, string $buttonText, string $buttonUrl): array
{
    $anchor = strtolower(str_replace(' ', '-', $name));

    return [
        builder_pro_seed_intro($make, $name . ' Hero', $anchor . '-hero', $heading, $body, $buttonText, $buttonUrl),
        builder_pro_seed_card_grid($make, $name . ' Portal Cards', $anchor . '-portal-cards', [
            ['Secure Access', 'Use approved credentials and current authorization.'],
            ['License Context', 'Keep product and license information tied to the account.'],
            ['Support Path', 'Contact SentinelHunter if access or scope details need review.'],
        ]),
    ];
}

function builder_pro_rekey_seed_tree(array $page, string $slug): array
{
    $counter = 0;
    $rekey = static function (array $element) use (&$rekey, &$counter, $slug): array {
        $counter++;
        $type = preg_replace('/[^a-z0-9_]/', '_', strtolower((string)($element['type'] ?? 'element'))) ?: 'element';
        $element['id'] = $type . '_' . $slug . '_' . $counter;
        $children = [];
        foreach (($element['children'] ?? []) as $child) {
            if (is_array($child)) {
                $children[] = $rekey($child);
            }
        }
        $element['children'] = $children;

        return $element;
    };

    $page['tree'] = $rekey($page['tree']);
    $page['tree']['id'] = 'page_' . $slug;

    return $page;
}

function builder_pro_page_exists(string $slug): bool
{
    if (!builder_pro_table_available()) {
        return false;
    }

    try {
        $stmt = db()->prepare('SELECT 1 FROM builder_pages WHERE page_slug = :slug LIMIT 1');
        $stmt->execute([':slug' => builder_pro_normalize_slug($slug)]);

        return (bool)$stmt->fetchColumn();
    } catch (Throwable) {
        return false;
    }
}

function builder_pro_load_sample_page(): array
{
    $samplePath = dirname(__DIR__) . '/examples/builder_pro_sample_page.json';
    if (is_file($samplePath)) {
        try {
            $json = file_get_contents($samplePath);
            if (is_string($json)) {
                $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                if (builder_pro_validate_page_json($data) === []) {
                    return $data;
                }
            }
        } catch (Throwable) {
            // Fall through to the in-code sample so Builder Pro can still open.
        }
    }

    return builder_pro_sample_page();
}

function builder_pro_page_for_slug(string $slug, array $page): array
{
    $slug = builder_pro_normalize_slug($slug);
    $page['page'] = is_array($page['page'] ?? null) ? $page['page'] : [];
    $page['page']['slug'] = $slug;
    if (!isset($page['page']['title']) || !is_string($page['page']['title']) || trim($page['page']['title']) === '') {
        $page['page']['title'] = ucwords(str_replace('_', ' ', $slug));
    }

    return $page;
}

function builder_pro_page_source_type(array $page): string
{
    $source = $page['globals']['source'] ?? [];
    if (!is_array($source)) {
        return '';
    }

    return builder_pro_import_safe_source_type((string)($source['type'] ?? ''));
}

function builder_pro_page_source_label(array $page, string $storageState = ''): string
{
    $sourceType = builder_pro_page_source_type($page);
    if ($sourceType === 'cms_import') {
        return 'Imported CMS page';
    }
    if ($sourceType === 'builder_seed') {
        return 'Seeded Builder Page';
    }
    if ($storageState === 'missing_record') {
        return 'Missing Builder Page';
    }
    if ($storageState === 'sample_mode') {
        return 'Sample Mode';
    }
    if ($storageState === 'storage_ready') {
        return 'Storage Ready';
    }

    return '';
}

function builder_pro_import_safe_source_type(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9_-]+/', '_', $value) ?: '';

    return substr(trim($value, '_-'), 0, 80);
}

function builder_pro_load_page(string $slug): array
{
    $slug = builder_pro_normalize_slug($slug);
    if (!builder_pro_table_available()) {
        return [
            'ok' => true,
            'source' => 'sample',
            'storage_state' => 'sample_mode',
            'source_label' => 'Sample Mode',
            'saved' => false,
            'warning' => 'Sample Mode - builder_pages table is not installed. Import database/phase_builder_pro1_schema.sql, then run scripts/builder_pro_seed_pages.php.',
            'page' => builder_pro_seed_page_json($slug),
        ];
    }

    try {
        $stmt = db()->prepare('SELECT page_slug, builder_json, status, updated_at FROM builder_pages WHERE page_slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            $data = json_decode((string)$row['builder_json'], true, 512, JSON_THROW_ON_ERROR);
            $errors = builder_pro_validate_page_json($data);
            if ($errors !== []) {
                return [
                    'ok' => false,
                    'source' => 'database',
                    'storage_state' => 'storage_error',
                    'source_label' => 'Storage Error',
                    'saved' => true,
                    'warning' => '',
                    'page' => null,
                    'errors' => $errors,
                ];
            }

            return [
                'ok' => true,
                'source' => 'database',
                'storage_state' => 'storage_ready',
                'source_label' => builder_pro_page_source_label($data, 'storage_ready'),
                'saved' => true,
                'warning' => '',
                'page' => $data,
                'status' => (string)($row['status'] ?? 'draft'),
                'updated_at' => (string)($row['updated_at'] ?? ''),
            ];
        }
    } catch (Throwable) {
        return [
            'ok' => true,
            'source' => 'sample',
            'storage_state' => 'storage_error',
            'source_label' => 'Storage Error',
            'saved' => false,
            'warning' => 'Builder Pro storage is unavailable; using a page-specific starter JSON.',
            'page' => builder_pro_seed_page_json($slug),
        ];
    }

    return [
        'ok' => true,
        'source' => 'sample',
        'storage_state' => 'missing_record',
        'source_label' => 'Missing Builder Page',
        'saved' => false,
        'warning' => 'Missing Page Record - no Builder Pro page exists for this slug. Run scripts/builder_pro_seed_pages.php or save this page to create it.',
        'page' => builder_pro_seed_page_json($slug),
    ];
}

function builder_pro_decode_json(mixed $json): array
{
    if (is_array($json)) {
        return ['ok' => true, 'data' => $json, 'errors' => []];
    }

    if (!is_string($json)) {
        return ['ok' => false, 'data' => null, 'errors' => ['Builder JSON must be a JSON string or array.']];
    }

    try {
        return ['ok' => true, 'data' => json_decode($json, true, 512, JSON_THROW_ON_ERROR), 'errors' => []];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'errors' => ['Builder JSON is not valid JSON.']];
    }
}

function builder_pro_save_page(string $slug, mixed $json, string $status = 'draft'): array
{
    $slug = builder_pro_normalize_slug($slug);
    $status = in_array($status, ['draft', 'published', 'archived'], true) ? $status : 'draft';
    $decoded = builder_pro_decode_json($json);
    if (!$decoded['ok']) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder JSON is invalid.', 'errors' => $decoded['errors']];
    }

    $data = $decoded['data'];
    $data = builder_pro_page_for_slug($slug, is_array($data) ? $data : []);
    $data['page']['status'] = $status;
    $errors = builder_pro_validate_page_json($data);
    if ($errors !== []) {
        return ['ok' => false, 'saved' => false, 'message' => 'Builder JSON failed validation.', 'errors' => $errors];
    }

    if (!builder_pro_table_available()) {
        return [
            'ok' => false,
            'saved' => false,
            'message' => 'Builder JSON is valid, but builder_pages table is not installed. Import database/phase_builder_pro1_schema.sql before saving.',
            'warning' => 'Sample Mode - builder_pages table is not installed',
            'page' => $data,
        ];
    }

    try {
        $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = db()->prepare(
            'INSERT INTO builder_pages (page_slug, builder_json, status, created_at, updated_at)
             VALUES (:slug, :json, :status, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE builder_json = VALUES(builder_json), status = VALUES(status), updated_at = UTC_TIMESTAMP()'
        );
        $stmt->execute([':slug' => $slug, ':json' => $payload, ':status' => $status]);

        return ['ok' => true, 'saved' => true, 'message' => 'Builder page saved.', 'page' => $data, 'source_label' => builder_pro_page_source_label($data, 'storage_ready')];
    } catch (Throwable) {
        return [
            'ok' => false,
            'saved' => false,
            'message' => 'Builder Pro storage could not save the page.',
            'errors' => ['Storage write failed.'],
        ];
    }
}
