<section class="page-intro">
    <div>
        <small><?= e($title) ?></small>
        <h1><?= e($content['heading']) ?> <?php if ($content['highlight']): ?><em><?= e($content['highlight']) ?></em><?php endif; ?></h1>
        <p><?= e($content['intro']) ?></p>
        <?php if ($page === 'about'): ?>
            <a class="btn" href="?page=services"><?= e($copy['explore']) ?> ↗</a>
        <?php endif; ?>
    </div>
    <?php if ($content['filename']): ?><div class="frame">
        <img src="<?= e(photo($content['filename'])) ?>" alt="<?= e($content['alt_text']) ?>">
        <svg class="spark" viewBox="0 0 100 100" aria-hidden="true">
            <path d="M48 8L53 89M12 53L89 45M21 22L79 76M20 81L79 18" stroke="currentColor" stroke-width="12" stroke-linecap="round"/>
        </svg>
    </div>
<?php endif; ?></section>

