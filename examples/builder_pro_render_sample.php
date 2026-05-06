<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/builder_pro_renderer.php';

$samplePath = __DIR__ . '/builder_pro_sample_page.json';
$sampleJson = is_file($samplePath) ? (string)file_get_contents($samplePath) : '';
$result = builder_pro_render_page($sampleJson, [
    'site' => [
        'name' => 'SentinelHunter',
        'tagline' => 'Security scanner',
    ],
    'page' => [
        'title' => 'SentinelHunter Security Scanner',
        'slug' => 'home',
    ],
    'user' => [
        'email' => '',
    ],
    'license' => [
        'plan' => '',
    ],
]);

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>SentinelBuilder Pro Render Sample</title>
    <style>
        body {
            margin: 0;
            color: #fff;
            background: #050505;
            font-family: Arial, sans-serif;
        }
        .sbp-render-error {
            max-width: 900px;
            margin: 4rem auto;
            padding: 1.5rem;
            border: 1px solid #ff2525;
            border-radius: 12px;
            background: rgba(255, 37, 37, 0.12);
        }
        <?= $result['ok'] ? $result['css'] : '' ?>
    </style>
</head>
<body>
<?php if ($result['ok']): ?>
    <?= $result['html'] ?>
<?php else: ?>
    <section class="sbp-render-error">
        <h1>Render failed</h1>
        <ul>
            <?php foreach (($result['errors'] ?? []) as $error): ?>
                <li><?= htmlspecialchars((string)$error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
</body>
</html>
