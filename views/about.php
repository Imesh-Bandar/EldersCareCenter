<?php require __DIR__.'/intro.php'; ?>
<section class="story">
    <div>
        <small><?= e($copy['eyebrow']) ?></small>
        <h2><?= e($copy['story']) ?></h2>
    </div>
    <div>
        <p><?= e($copy['first_text']) ?></p>
        <p><?= e($copy['second_text']) ?></p>
        <a class="link" href="?page=faq"><?= e($copy['faq']) ?> ↗</a>
    </div>
</section>
<section class="facts">
    <a href="?page=services"><strong><?= count($services) ?></strong><?= e($copy['services']) ?> ↗</a>
    <a href="?page=caregivers"><strong><?= count($team) ?></strong><?= e($copy['team']) ?> ↗</a>
    <a href="?page=book"><strong>60 min</strong><?= e($copy['duration']) ?> ↗</a>
</section>
<section class="callout">
    <h2><?= e($copy['callout']) ?></h2>
    <a class="btn" href="?page=caregivers"><?= e($copy['button']) ?> ↗</a>
</section>

