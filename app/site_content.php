<?php
declare(strict_types=1);

return [
    'site' => [
        'name' => 'SentinelHunter',
        'tagline' => 'Authorized security review, coverage validation, and client-ready findings.',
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
        'eyebrow' => 'SentinelHunter Pilot Security Review',
        'headline' => 'Validate security coverage before findings reach your client.',
        'subtitle' => 'A focused review for one authorized target, built to reduce false positives, confirm discovery coverage, and produce clear technical and executive reporting.',
        'ctas' => [
            ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
            ['label' => 'View Pricing', 'href' => '/pricing.php', 'variant' => 'secondary'],
        ],
        'signals' => [
            ['label' => 'Target', 'value' => '1 authorized target'],
            ['label' => 'Coverage', 'value' => 'API + JS + parameters'],
            ['label' => 'Gating', 'value' => '401 / 403 / 404'],
            ['label' => 'Reports', 'value' => 'JSON + HTML'],
        ],
    ],
    'product' => [
        'eyebrow' => 'Security product surface',
        'headline' => 'A clean website foundation for review workflows and future portal delivery.',
        'subtitle' => 'Phase 1.5 focuses on the public product experience only. Authenticated portal, licensing, and payment workflows remain reserved for later phases.',
        'features' => [
            [
                'title' => 'Discovery Coverage',
                'text' => 'Review API, JavaScript, and parameter discovery paths for one approved target.',
            ],
            [
                'title' => 'Access-Control Gating',
                'text' => 'Handle 401, 403, and 404 cases carefully so reports stay practical and defensible.',
            ],
            [
                'title' => 'Auth / BOLA Readiness',
                'text' => 'Identify whether customer-provided evidence supports deeper authorization testing.',
            ],
            [
                'title' => 'Report Delivery',
                'text' => 'Prepare JSON and HTML reports with executive and technical summaries.',
            ],
            [
                'title' => 'Authorized Scope',
                'text' => 'Keep review boundaries clear, non-destructive, and aligned to customer approval.',
            ],
            [
                'title' => 'False-Positive Reduction',
                'text' => 'Use gating and review context to reduce noisy findings before delivery.',
            ],
        ],
        'ctas' => [
            ['label' => 'See Product', 'href' => '/product.php', 'variant' => 'secondary'],
            ['label' => 'Read Docs', 'href' => '/docs.php', 'variant' => 'ghost'],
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
            ['label' => 'Book / Request Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
            ['label' => 'View Pricing', 'href' => '/pricing.php', 'variant' => 'secondary'],
        ],
    ],
    'pricing' => [
        'eyebrow' => 'Pricing',
        'headline' => 'Start with a focused pilot review.',
        'subtitle' => 'Simple public pricing for first pilot customers, with custom scope available after authorization and review boundaries are clear.',
        'cards' => [
            [
                'label' => 'Pilot Review',
                'price' => '$99-$299',
                'note' => 'One-time per authorized target for first pilot customers only.',
                'features' => [
                    '1 authorized target',
                    'Discovery coverage review',
                    'False-positive gating review',
                    'JSON and HTML reports',
                ],
                'cta' => ['label' => 'Start Pilot Review', 'href' => '/pilot-review.php', 'variant' => 'primary'],
                'featured' => true,
            ],
            [
                'label' => 'Expanded Review',
                'price' => 'Custom',
                'note' => 'For approved scopes that need multiple targets or deeper evidence review.',
                'features' => [
                    'Scoped targets',
                    'Approved testing rules',
                    'Prioritized findings summary',
                    'Recommended next steps',
                ],
                'cta' => ['label' => 'Contact', 'href' => '/contact.php', 'variant' => 'secondary'],
                'featured' => false,
            ],
            [
                'label' => 'Portal Readiness',
                'price' => 'Custom',
                'note' => 'For teams planning secure reporting, delivery, and future license portal workflows.',
                'features' => [
                    'Security foundation review',
                    'Deployment guidance',
                    'Operational checklist',
                    'Roadmap alignment',
                ],
                'cta' => ['label' => 'Read Docs', 'href' => '/docs.php', 'variant' => 'ghost'],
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
            'Business logic review requires customer-provided evidence or approved test scope',
        ],
    ],
    'docs' => [
        'eyebrow' => 'Docs',
        'headline' => 'Phase 1.5 operating notes for the public site.',
        'subtitle' => 'The docs page keeps deployment, security, and scope expectations visible without introducing private portal features.',
        'blocks' => [
            [
                'title' => 'Secure Bootstrap',
                'text' => 'Requests load the bootstrap, start secure sessions, apply security headers, and use production-safe error handling.',
            ],
            [
                'title' => 'Editable Content',
                'text' => 'Public copy, navigation, CTAs, pricing cards, docs blocks, and pilot offer content live in app/site_content.php.',
            ],
            [
                'title' => 'Theme Config',
                'text' => 'Palette and visual theme values live in app/theme.php for safe Phase 1.5 editing without an admin panel.',
            ],
            [
                'title' => 'Phase Boundary',
                'text' => 'Users, admins, licenses, license activation, payment, and customer dashboard features remain outside Phase 1.5.',
            ],
        ],
    ],
    'contact' => [
        'eyebrow' => 'Contact',
        'headline' => 'Request a scoped, authorized review.',
        'subtitle' => 'Send a short note about your target, timeline, and review goal. SentinelHunter will respond with next steps for approved, non-destructive testing.',
        'sidebar_title' => 'What to include',
        'sidebar_text' => 'Share the target type, approval status, preferred timeline, and whether you have evidence for business logic or authorization review.',
        'signals' => [
            'Pilot review questions',
            'Scope requests',
            'Deployment inquiries',
        ],
    ],
];
