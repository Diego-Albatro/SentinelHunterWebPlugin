<?php
declare(strict_types=1);

return [
    'site' => [
        'name' => 'SentinelHunter',
        'tagline' => 'License-backed security scanner, pilot security review, and client-ready reporting.',
    ],
    'navigation' => [
        ['label' => 'Home', 'href' => '/index.php', 'page' => 'index.php'],
        ['label' => 'Product', 'href' => '/product.php', 'page' => 'product.php'],
        ['label' => 'Pricing', 'href' => '/pricing.php', 'page' => 'pricing.php'],
        ['label' => 'Pilot Review', 'href' => '/pilot-review.php', 'page' => 'pilot-review.php'],
        ['label' => 'Docs', 'href' => '/docs.php', 'page' => 'docs.php'],
        ['label' => 'Contact', 'href' => '/contact.php', 'page' => 'contact.php'],
    ],
    'hero' => [
        'eyebrow' => 'Enterprise Cybersecurity',
        'headline_lines' => ['Secure. Detect.', 'Respond.'],
        'headline' => 'Secure. Detect. Respond.',
        'subtitle' => 'SentinelHunter helps teams validate coverage, uncover vulnerable surfaces, and turn authorized testing into client-ready reports.',
        'ctas' => [
            ['label' => 'Get Started', 'href' => '/pilot-review.php', 'variant' => 'primary'],
            ['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'secondary'],
        ],
        'signals' => [
            ['label' => 'API + JavaScript discovery', 'text' => 'Find hidden routes and exposed parameters'],
            ['label' => 'Auth/BOLA readiness', 'text' => 'Prepare authorization evidence safely'],
            ['label' => 'Client-ready reports', 'text' => 'JSON, HTML, executive, and technical summaries'],
        ],
    ],
    'product' => [
        'eyebrow' => 'The SentinelHunter Platform',
        'headline' => 'One Platform. Total Visibility.',
        'subtitle' => 'A license-backed scanner and review workflow for authorized vulnerability discovery, evidence review, and polished security reporting.',
        'features' => [
            [
                'title' => 'API Discovery',
                'text' => 'Identify API routes, methods, parameters, and exposure patterns before findings are delivered.',
            ],
            [
                'title' => 'JavaScript Discovery',
                'text' => 'Extract useful routes and client-side signals from modern JavaScript-heavy applications.',
            ],
            [
                'title' => 'Parameter Discovery',
                'text' => 'Map query, body, and route parameters to guide safe review and triage.',
            ],
            [
                'title' => 'Auth/BOLA Readiness',
                'text' => 'Prepare evidence for authorization testing without moving beyond approved scope.',
            ],
            [
                'title' => 'False-Positive Gating',
                'text' => 'Handle 401, 403, and 404 cases carefully to reduce noisy access-control findings.',
            ],
            [
                'title' => 'Client-Ready Reports',
                'text' => 'Generate JSON and HTML outputs with executive and technical summaries.',
            ],
        ],
        'ctas' => [
            ['label' => 'Explore Platform', 'href' => '/product.php', 'variant' => 'primary'],
            ['label' => 'Read Docs', 'href' => '/docs.php', 'variant' => 'secondary'],
        ],
    ],
    'pilot_offer' => [
        'title' => 'SentinelHunter Pilot Security Review',
        'description' => 'A focused security review for one authorized target, designed to validate coverage, reduce false positives, and produce client-ready findings.',
        'includes_title' => 'Includes',
        'includes' => [
            'Authorized scan of 1 target',
            'API, JavaScript, and parameter discovery coverage',
            'Access-control false-positive gating for 401/403/404 cases',
            'Auth/BOLA readiness review',
            'Business logic dry-run review when customer-provided evidence is available',
            'JSON and HTML reports',
            'Executive summary',
            'Technical findings summary',
        ],
        'pricing_title' => 'Introductory Pilot Pricing',
        'price' => '$99-$299',
        'price_note' => 'One-time per authorized target for first pilot customers only.',
        'scope_title' => 'Scope',
        'scope' => [
            '1 target',
            'Authorized testing only',
            'No destructive testing',
            'No payment, refund, checkout, or coupon-abuse automation',
            'Business logic review requires customer-provided test evidence or approved test scope',
            'Final delivery includes report, summary, and recommended next steps',
        ],
        'ctas' => [
            ['label' => 'Book a Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
            ['label' => 'Request a Demo', 'href' => '/contact.php', 'variant' => 'secondary'],
        ],
    ],
    'pricing' => [
        'eyebrow' => 'Pricing Plans',
        'headline' => 'Simple Pricing. Serious Security.',
        'subtitle' => 'Start with a focused pilot review. No checkout is enabled yet; every engagement is authorized and reviewed manually.',
        'cards' => [
            [
                'label' => 'Pilot Review',
                'price' => '$99-$299',
                'note' => 'One-time per authorized target for first pilot customers only.',
                'features' => [
                    '1 authorized target',
                    'API, JavaScript, and parameter discovery',
                    'Access-control false-positive gating',
                    'JSON and HTML reports',
                    'Executive and technical summary',
                ],
                'cta' => ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
                'featured' => true,
            ],
            [
                'label' => 'Expanded Review',
                'price' => 'Custom',
                'note' => 'For approved scopes that need multiple targets or deeper evidence review.',
                'features' => [
                    'Multiple approved targets',
                    'Auth/BOLA readiness review',
                    'Scope-specific reporting',
                    'Manual review notes',
                ],
                'cta' => ['label' => 'Contact Sales', 'href' => '/contact.php', 'variant' => 'secondary'],
                'featured' => false,
            ],
            [
                'label' => 'License Portal',
                'price' => 'Custom',
                'note' => 'For teams planning controlled SentinelHunter CLI/EXE access and license workflows.',
                'features' => [
                    'License-backed scanner access',
                    'Admin license management',
                    'Device reset workflow',
                    'Deployment guidance',
                ],
                'cta' => ['label' => 'Read Docs', 'href' => '/docs.php', 'variant' => 'secondary'],
                'featured' => false,
            ],
        ],
    ],
    'trust' => [
        'title' => 'Scope boundaries stay explicit.',
        'items' => [
            'Authorized testing only',
            'No destructive testing',
            'No payment, refund, checkout, or coupon-abuse automation',
            'Business logic review requires customer-provided evidence or approved scope',
        ],
    ],
    'docs' => [
        'eyebrow' => 'Documentation',
        'headline' => 'Documentation & Developer Guides. Build. Integrate. Secure.',
        'subtitle' => 'Guides for SentinelHunter setup, license portal operations, CLI usage, API behavior, and pilot review delivery.',
        'categories' => [
            'Getting Started',
            'License Setup',
            'API Reference',
            'Admin Portal',
            'CLI',
            'Pilot Review',
            'FAQ',
            'Release Notes',
        ],
        'blocks' => [
            [
                'title' => 'Getting Started',
                'text' => 'Prepare the PHP portal, configure environment secrets, import the schema, seed plans, and verify public pages.',
            ],
            [
                'title' => 'License Setup',
                'text' => 'Create licenses in the admin portal, distribute keys securely, and keep response secrets out of screenshots and logs.',
            ],
            [
                'title' => 'License API',
                'text' => 'Activate, verify, and deactivate devices with POST-only signed JSON responses and hashed device fingerprints.',
            ],
            [
                'title' => 'Pilot Review',
                'text' => 'Submit authorized scope, business logic evidence, Auth/BOLA notes, and delivery expectations for manual review.',
            ],
        ],
    ],
    'contact' => [
        'eyebrow' => "We're here to help",
        'headline' => "Talk to a Security Expert. We're listening.",
        'subtitle' => 'Have questions about the scanner, pilot security review, license portal, or deployment? Send a scoped request and we will respond with next steps.',
        'sidebar_title' => 'What to include',
        'sidebar_text' => 'Share the target type, authorization status, preferred timeline, and whether you have evidence for business logic or authorization review.',
        'signals' => [
            'Pilot review questions',
            'License portal setup',
            'Deployment readiness',
        ],
    ],
];
