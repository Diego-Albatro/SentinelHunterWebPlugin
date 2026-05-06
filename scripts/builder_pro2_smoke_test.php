<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/builder_pro_renderer.php';

$failures = [];

function builder_pro2_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

function builder_pro2_mutated_sample(callable $mutator): array
{
    $sample = builder_pro_sample_page();
    $mutator($sample);

    return $sample;
}

try {
    builder_pro2_check(function_exists('builder_pro_render_page'), 'renderer file loads', $failures);
    builder_pro2_check(function_exists('builder_pro_resolve_dynamic_tag'), 'dynamic tags file loads', $failures);

    $samplePath = __DIR__ . '/../examples/builder_pro_sample_page.json';
    builder_pro2_check(is_file($samplePath), 'sample JSON file exists', $failures);
    $sampleJson = is_file($samplePath) ? (string)file_get_contents($samplePath) : '';
    builder_pro2_check(builder_pro_validate_page_json($sampleJson) === [], 'sample JSON validates', $failures);

    $rendered = builder_pro_render_page($sampleJson, [
        'site' => ['name' => 'SentinelHunter', 'tagline' => 'Security scanner'],
        'user' => ['email' => 'customer@example.com'],
        'license' => ['plan' => 'Pilot'],
    ]);
    builder_pro2_check(($rendered['ok'] ?? false) === true, 'sample JSON renders successfully', $failures);
    $html = (string)($rendered['html'] ?? '');
    $css = (string)($rendered['css'] ?? '');
    builder_pro2_check(str_contains($html, 'Secure. Detect. Respond with SentinelHunter.'), 'rendered HTML includes expected heading text', $failures);
    builder_pro2_check(str_contains($html, 'Start Pilot Review'), 'rendered HTML includes expected button text', $failures);
    builder_pro2_check(str_contains($html, '<img') && str_contains($html, 'sentinel-shield.webp'), 'rendered HTML includes safe image tag', $failures);
    builder_pro2_check(str_contains($css, '.sbp-id-section_hero'), 'rendered CSS includes element classes', $failures);
    builder_pro2_check(str_contains($css, 'display:flex') && str_contains($css, 'flex-direction:column'), 'rendered CSS includes safe flex values', $failures);
    builder_pro2_check(str_contains($css, 'grid-template-columns:repeat(2, minmax(0, 1fr))'), 'rendered CSS includes safe grid values', $failures);
    builder_pro2_check(str_contains($css, '@media (max-width:680px)'), 'rendered CSS includes responsive media query', $failures);
    builder_pro2_check(!str_contains(strtolower($html . $css), '<script'), 'no raw script tag appears in rendered output', $failures);
    builder_pro2_check(!str_contains(strtolower($html . $css), 'javascript:'), 'no javascript URL appears in rendered output', $failures);
    builder_pro2_check(!str_contains(strtolower($html . $css), '<?php'), 'no PHP tag appears in rendered output', $failures);

    $dynamicPage = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][] = [
            'id' => 'section_dynamic',
            'type' => 'section',
            'name' => 'Dynamic',
            'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
            'children' => [
                [
                    'id' => 'dynamic_year',
                    'type' => 'dynamic_text',
                    'name' => 'Dynamic Year',
                    'settings' => [
                        'content' => ['text' => '{{site.name}} {{date.year}} {{date.today}}'],
                        'style' => [],
                        'advanced' => [],
                        'responsive' => [],
                    ],
                    'children' => [],
                ],
            ],
        ];
    });
    $dynamicRender = builder_pro_render_page($dynamicPage, ['site' => ['name' => 'SentinelHunter']]);
    builder_pro2_check(($dynamicRender['ok'] ?? false) === true && str_contains((string)$dynamicRender['html'], 'SentinelHunter ' . gmdate('Y')), 'dynamic tag site.name and date.year resolve safely', $failures);
    builder_pro2_check(($dynamicRender['ok'] ?? false) === true && str_contains((string)$dynamicRender['html'], gmdate('Y-m-d')), 'dynamic tag date.today resolves safely', $failures);

    $codePage = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][] = [
            'id' => 'section_code',
            'type' => 'section',
            'name' => 'Code',
            'settings' => ['content' => [], 'style' => [], 'advanced' => [], 'responsive' => []],
            'children' => [
                [
                    'id' => 'code_safe',
                    'type' => 'code_snippet',
                    'name' => 'Safe Code',
                    'settings' => [
                        'content' => ['code' => '<div class="safe">Hello</div>', 'language' => 'html'],
                        'style' => [],
                        'advanced' => [],
                        'responsive' => [],
                    ],
                    'children' => [],
                ],
            ],
        ];
    });
    $codeRender = builder_pro_render_page($codePage);
    builder_pro2_check(($codeRender['ok'] ?? false) === true && str_contains((string)$codeRender['html'], '&lt;div class=&quot;safe&quot;&gt;Hello&lt;/div&gt;'), 'code snippet renders escaped code', $failures);

    $scriptPage = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][1]['settings']['content']['text'] = '<script>alert(1)</script>';
    });
    $scriptRender = builder_pro_render_page($scriptPage);
    builder_pro2_check(($scriptRender['ok'] ?? false) === false || !str_contains(strtolower((string)($scriptRender['html'] ?? '')), '<script'), 'script tag content is rejected or escaped', $failures);

    $badUrl = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][2]['settings']['content']['button_url'] = 'javascript:alert(1)';
    });
    $badUrlRender = builder_pro_render_page($badUrl);
    builder_pro2_check(($badUrlRender['ok'] ?? false) === false, 'javascript URL is rejected', $failures);

    $unknownType = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][0]['type'] = 'unknown_widget';
    });
    $unknownTypeRender = builder_pro_render_page($unknownType);
    builder_pro2_check(($unknownTypeRender['ok'] ?? false) === false && (string)($unknownTypeRender['html'] ?? '') === '', 'unknown element type fails validation and does not render', $failures);

    $phpPage = builder_pro2_mutated_sample(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][1]['settings']['content']['text'] = '<?php echo "owned"; ?>';
    });
    $phpRender = builder_pro_render_page($phpPage);
    builder_pro2_check(($phpRender['ok'] ?? false) === false, 'arbitrary PHP in content is rejected', $failures);

    builder_pro2_check(is_file(__DIR__ . '/../examples/builder_pro_render_sample.php'), 'standalone render sample exists', $failures);
    builder_pro2_check(is_file(__DIR__ . '/../docs/builder_pro_renderer.md'), 'renderer docs exist', $failures);

    if ($failures !== []) {
        echo 'FAIL Builder-Pro-2 smoke test found ' . count($failures) . " issue(s).\n";
        exit(1);
    }

    echo "PASS Builder-Pro-2 smoke test completed.\n";
} catch (Throwable $exception) {
    echo 'FAIL Builder-Pro-2 smoke test exception: ' . $exception->getMessage() . "\n";
    exit(1);
}
