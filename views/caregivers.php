<?php require __DIR__.'/intro.php'; ?>
<section class="catalogue">
    <div class="chips" aria-label="Filter caregivers by service">
        <button data-filter="" aria-pressed="true"><?= e($copy['all']) ?></button>
        <?php foreach ($services as $s): ?>
            <button data-filter="<?= $s['id'] ?>" aria-pressed="false"><?= e($s['name']) ?></button>
        <?php endforeach; ?>
    </div>
    <div class="directory">
        <?php foreach ($staff as $person): ?>
        <article class="staff" data-offers="<?= e(implode(',', array_keys($person['offers']))) ?>">
            <img src="<?= e(photo($person['photo'])) ?>" alt="<?= e($person['name']) ?>">
            <div>
                <small><?= e($person['specialty']) ?></small>
                <h3><?= e($person['name']) ?></h3>
                <p><?= $person['next_hour'] ? e($copy['next']).' · '.when($person['next_hour']) : e($copy['empty']) ?></p>
                <?php foreach ($person['offers'] as $key => $name): ?>
                    <a data-offer="<?= $key ?>" href="?page=book&amp;service=<?= $key ?>&amp;staff=<?= $person['id'] ?>">
                        <?= e($name) ?> <span>↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="no-results" role="status" <?= $staff ? 'hidden' : '' ?>>No matching caregivers. <a href="?page=contact">Ask about availability</a>.</p>
</section>

