<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from the CLI.\n";
    exit(1);
}

require_once __DIR__ . '/../app/builder_pro_schema.php';
require_once __DIR__ . '/../app/builder_pro_validator.php';

$failures = [];

function builder_pro1_check(bool $condition, string $message, array &$failures): void
{
    if ($condition) {
        echo "PASS {$message}\n";
        return;
    }

    echo "FAIL {$message}\n";
    $failures[] = $message;
}

function builder_pro1_sample_with_mutation(callable $mutator): array
{
    $sample = builder_pro_sample_page();
    $mutator($sample);

    return $sample;
}

try {
    builder_pro1_check(function_exists('builder_pro_allowed_element_types'), 'schema helper loads', $failures);
    builder_pro1_check(function_exists('builder_pro_validate_page_json'), 'validator helper loads', $failures);

    $default = builder_pro_default_page_schema();
    builder_pro1_check(builder_pro_validate_page_json($default) === [], 'default page schema is valid', $failures);

    $sample = builder_pro_sample_page();
    builder_pro1_check(builder_pro_validate_page_json($sample) === [], 'sample nested page is valid', $failures);
    builder_pro1_check(($sample['tree']['children'][0]['children'][0]['type'] ?? '') === 'container', 'nested containers are supported', $failures);

    builder_pro1_check(builder_pro_validate_style_value('display', 'flex') === [], 'flex display setting validates', $failures);
    builder_pro1_check(builder_pro_validate_style_value('flex_direction', 'column') === [], 'flex direction setting validates', $failures);
    builder_pro1_check(builder_pro_validate_style_value('grid_template_columns', 'repeat(3, minmax(0, 1fr))') === [], 'grid setting validates', $failures);

    $responsiveErrors = builder_pro_validate_settings([
        'content' => [],
        'style' => [],
        'advanced' => [],
        'responsive' => [
            'tablet' => ['style' => ['gap' => '20px']],
            'mobile' => ['style' => ['grid_template_columns' => '1fr']],
        ],
    ]);
    builder_pro1_check($responsiveErrors === [], 'responsive settings validate', $failures);

    builder_pro1_check(builder_pro_validate_dynamic_tag('{{site.name}}'), 'allowed site dynamic tag validates', $failures);
    builder_pro1_check(builder_pro_validate_dynamic_tag('{{page.title}}'), 'allowed page dynamic tag validates', $failures);
    builder_pro1_check(!builder_pro_validate_dynamic_tag('{{evil.value}}'), 'unknown dynamic tag is rejected', $failures);

    $unknownTag = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][0]['settings']['content']['text'] = 'Bad {{evil.value}}';
    });
    builder_pro1_check(builder_pro_validate_page_json($unknownTag) !== [], 'unknown dynamic tag in content is rejected', $failures);

    $badUrl = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][2]['settings']['content']['button_url'] = 'javascript:alert(1)';
    });
    builder_pro1_check(builder_pro_validate_page_json($badUrl) !== [], 'javascript URL is rejected', $failures);

    $scriptTag = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][1]['settings']['content']['text'] = '<script>alert(1)</script>';
    });
    builder_pro1_check(builder_pro_validate_page_json($scriptTag) !== [], 'script tag content is rejected', $failures);

    $unknownType = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['type'] = 'php_widget';
    });
    builder_pro1_check(builder_pro_validate_page_json($unknownType) !== [], 'unknown element type is rejected', $failures);

    $phpString = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['children'][0]['children'][0]['children'][1]['settings']['content']['text'] = '<?php echo "owned"; ?>';
    });
    builder_pro1_check(builder_pro_validate_page_json($phpString) !== [], 'arbitrary PHP string is rejected', $failures);

    $badStyle = builder_pro1_sample_with_mutation(static function (array &$page): void {
        $page['tree']['children'][0]['settings']['style']['position'] = 'fixed';
    });
    builder_pro1_check(builder_pro_validate_page_json($badStyle) !== [], 'unknown style property is rejected', $failures);

    $samplePath = __DIR__ . '/../examples/builder_pro_sample_page.json';
    builder_pro1_check(is_file($samplePath), 'sample JSON file exists', $failures);
    if (is_file($samplePath)) {
        $json = (string)file_get_contents($samplePath);
        builder_pro1_check(builder_pro_validate_page_json($json) === [], 'sample JSON file validates', $failures);
    }

    builder_pro1_check(is_file(__DIR__ . '/../database/phase_builder_pro1_schema.sql'), 'optional Builder Pro migration exists', $failures);
    builder_pro1_check(is_file(__DIR__ . '/../docs/builder_pro_architecture.md'), 'architecture docs exist', $failures);
    builder_pro1_check(is_file(__DIR__ . '/../docs/builder_pro_json_schema.md'), 'JSON schema docs exist', $failures);

    if ($failures !== []) {
        echo 'FAIL Builder-Pro-1 smoke test found ' . count($failures) . " issue(s).\n";
        exit(1);
    }

    echo "PASS Builder-Pro-1 smoke test completed.\n";
} catch (Throwable $exception) {
    echo 'FAIL Builder-Pro-1 smoke test exception: ' . $exception->getMessage() . "\n";
    exit(1);
}
