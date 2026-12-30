<section class="hero">
    <div class="intro">
        <small><i></i> <?= e($copy['eyebrow']) ?></small>
        <h1><?= e($content['heading']) ?><br><em><?= e($content['highlight']) ?></em></h1>
        <p><?= e($content['intro']) ?></p>
        <div class="actions">
            <a class="btn" href="?page=book"><?= e($copy['book']) ?> <b>↗</b></a>
            <a class="link" href="?page=services"><?= e($copy['explore']) ?> ↗</a>
        </div>
    </div>
    <div class="portrait">
        <?php if ($content['filename']): ?><svg class="photo" viewBox="0 0 550 520" role="img" aria-label="<?= e($content['alt_text']) ?>">
            <defs>
                <clipPath id="petal">
                    <path d="M277 24 C409 -36 538 50 516 178 C602 271 522 460 401 439 C345 557 137 535 131 432 C-2 411 -31 242 53 180 C23 50 166 -39 277 24Z"/>
                </clipPath>
            </defs>
            <image href="<?= e(photo($content['filename'])) ?>" width="550" height="520" preserveAspectRatio="xMidYMid slice" clip-path="url(#petal)"/>
        </svg>
        <svg class="spark" viewBox="0 0 100 100" aria-hidden="true">
            <path d="M48 8L53 89M12 53L89 45M21 22L79 76M20 81L79 18" stroke="currentColor" stroke-width="12" stroke-linecap="round"/>
        </svg>
        <?php endif; ?>
        <?php if ($team && isset($live['caregivers'])): ?>
        <a href="?page=caregivers" class="badge">
            <span><?php foreach ($team as $person): ?>
                <img src="<?= e(photo($person['photo'])) ?>" alt="">
            <?php endforeach; ?></span>
            <?= e($copy['badge']) ?> ↗
        </a>
        <?php endif; ?>
    </div>
</section>
<section id="services">
    <small><?= e($copy['services']) ?></small>
    <h2><?= e($copy['services_heading']) ?></h2>
    <div class="grid">
        <?php foreach ($services as $s): ?>
        <a class="card" href="?page=book&amp;service=<?= $s['id'] ?>">
            <?php if ($s['photo']): ?>
                <img src="<?= e(photo($s['photo'])) ?>" alt="">
            <?php else: ?>
                <?= icon([1=>'services',2=>'caregivers',3=>'history',4=>'users'][$s['id']] ?? 'services') ?>
            <?php endif; ?>
            <b>↗</b>
            <h3><?= e($s['name']) ?></h3>
            <p><?= e($s['description']) ?></p>
            <strong>Rs. <?= number_format($s['rate'], 2) ?> / hour</strong>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<section id="how"><small><?= e($copy['how']) ?></small>
    <h2><?= e($copy['steps']) ?></h2>
    <div class="grid">
        <article>
            <h3>01 &nbsp; <?= e($copy['first']) ?></h3>
            <p><?= e($copy['first_text']) ?></p>
        </article>
        <article>
            <h3>02 &nbsp; <?= e($copy['second']) ?></h3>
            <p><?= e($copy['second_text']) ?></p>
        </article>
        <article>
            <h3>03 &nbsp; <?= e($copy['third']) ?></h3>
            <p><?= e($copy['third_text']) ?></p>
        </article>
    </div>
</section>
<?php if ($team && isset($live['caregivers'])): ?>
<section id="team"><small><?= e($copy['team']) ?></small>
    <h2><?= e($copy['team_heading']) ?></h2>
    <div class="grid">
        <?php foreach ($team as $person): ?>
        <article>
            <img class="profile" src="<?= e(photo($person['photo'])) ?>" alt="">
            <h3><?= e($person['name']) ?></h3><?= e($person['specialty']) ?>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

