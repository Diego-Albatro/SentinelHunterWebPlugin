<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$content = site_content();
$docs = $content['docs'];
$trust = $content['trust'];

render_header('Docs', 'SentinelHunter setup and security documentation overview.');
?>
<section class="page-hero">
    <p class="eyebrow"><?= e($docs['eyebrow']) ?></p>
    <h1><?= e($docs['headline']) ?></h1>
    <p><?= e($docs['subtitle']) ?></p>
</section>

<section class="docs-list">
    <?php foreach ($docs['blocks'] as $index => $block): ?>
        <article class="doc-item">
            <span><?= e(str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
            <div>
                <h2><?= e($block['title']) ?></h2>
                <p><?= e($block['text']) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="scope-strip">
    <h2><?= e($trust['title']) ?></h2>
    <ul>
        <?php foreach ($trust['items'] as $item): ?>
            <li><?= e($item) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
render_footer();
