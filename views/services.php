<?php require __DIR__.'/intro.php'; ?>
<section class="catalogue">
    <div class="section-head">
        <h2><?= e($copy['title']) ?></h2>
        <label><?= e($copy['search']) ?><input type="search" id="service-search" placeholder="Search services"></label>
    </div>
    <div class="service-grid">
        <?php foreach ($services as $s): ?>
        <article class="offering">
            <div class="offering-head">
                <?php if ($s['photo']): ?>
                    <img src="<?= e(photo($s['photo'])) ?>" alt="">
                <?php else: ?>
                    <?= icon([1=>'services',2=>'caregivers',3=>'history',4=>'users'][$s['id']] ?? 'services') ?>
                <?php endif; ?>
                <strong>Rs. <?= number_format($s['rate'], 2) ?> / hour</strong>
            </div>
            <h3><?= e($s['name']) ?></h3>
            <p><?= e($s['description']) ?></p>
            <div class="choice">
                <a href="?page=caregivers&amp;service=<?= $s['id'] ?>" class="faces">
                    <?php foreach (array_slice($byService[$s['id']] ?? [], 0, 3) as $person): ?>
                        <img src="<?= e(photo($person['photo'])) ?>" alt="">
                    <?php endforeach; ?>
                    <span><?= e($copy['team']) ?></span>
                </a>
                <a class="btn" href="?page=book&amp;service=<?= $s['id'] ?>"><?= e($copy['book']) ?> ↗</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="no-results" role="status" <?= $services ? 'hidden' : '' ?>>No matching services. Try another search or <a href="?page=contact">contact us</a>.</p>
</section>

