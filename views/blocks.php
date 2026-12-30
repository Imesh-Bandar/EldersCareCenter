<?php if ($content && $content['body']): ?>
<section class="prose"><?= nl2br(e($content['body'])) ?></section>
<?php endif; ?>
<?php foreach ($blocks as $block): ?>
<section class="content-block">
    <?php if ($block['filename']): ?>
    <img src="<?= e(photo($block['filename'])) ?>" alt="<?= e($block['alt_text']) ?>">
    <?php endif; ?>
    <div>
        <h2><?= e($block['heading']) ?></h2>
        <p><?= nl2br(e($block['body'])) ?></p>
        <?php if ($block['destination']): ?>
        <a class="btn" href="<?= e($block['destination']) ?>"><?= e($block['link_label']) ?> ↗</a>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
