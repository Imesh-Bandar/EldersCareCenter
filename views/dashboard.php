<?php
$memberLink = static fn($key) => $family && $key === 'availability'
    ? '?page=book'
    : '?page=dashboard&area=' . $key;
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title) ?> · Suwasewana</title>
        <link rel="stylesheet" href="assets/admin.css">
        <script defer src="assets/jquery.js"></script>
        <script defer src="assets/admin.js"></script>
        <script defer src="assets/member.js"></script>
    </head>
    <body class="member">
        <aside>
            <a class="logo" href="./"><?php require __DIR__ . '/brand.php'; ?></a>
            <small><?= ucfirst($role) ?> workspace</small>
            <nav>
                <?php foreach ($sections as $key => [$label, $symbol]): ?>
                <a class="<?= $area === $key ? 'current' : '' ?>" href="<?= $memberLink($key) ?>"><?= icon($symbol) . $label ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="bottom">
                <a href="./">View website ↗</a>
                <form method="post">
                    <?php token(); ?>
                    <button name="action" value="logout">Sign out</button>
                </form>
            </div>
        </aside>
        <main>
            <header><span><?= ucfirst($role) ?> dashboard</span>
                <div class="identity"><strong><?= e($user['name']) ?></strong>
                    <a href="<?= $memberLink('profile') ?>" aria-label="Open profile">
                        <?php if ($user['photo']): ?>
                        <img src="<?= photo($user['photo']) ?>" alt="">
                        <?php else: echo icon('users'); endif; ?>
                    </a>
                </div>
            </header>
            <div class="content">
                <div class="heading">
                    <div><small><?= date('l, j F Y') ?> · Colombo</small>
                        <h1><?= $area === 'overview' ? 'Hello, ' . e(explode(' ', $user['name'])[0]) : $title ?></h1>
                    </div>
                    <?php if ($area !== 'availability'): ?>
                    <a href="<?= $memberLink('availability') ?>" class="btn"><?= $family ? '＋ Book a visit' : 'Manage availability ↗' ?></a>
                    <?php endif; ?>
                </div>
                <?php if ($message): ?>
                <p role="alert"><?= e($message) ?></p>
                <?php endif; ?>
                <?php if ($area === 'profile'):
                    require __DIR__ . '/profile.php';
                elseif ($area === 'availability'):
                    require __DIR__ . ($family ? '/book.php' : '/availability.php');
                else:
                    if ($area === 'overview'):
                        ?>
                <div class="stats">
                    <?php foreach ($stats as [$label, $number, $symbol, $target]): ?>
                    <a href="<?= $memberLink($target) ?>">
                        <div><?= icon($symbol) ?> ↗</div><strong><?= $number ?></strong><?= $label ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($active):
                    $next = $active[0]; ?>
                <section class="next">
                    <div><small><?= $next['status'] === 'Requested' ? 'Pending request' : 'Next visit' ?></small>
                        <h2><?= e($next['title']) ?></h2>
                        <?= e($next['patient']) ?> · <?= when($next['starts']) ?>
                    </div>
                    <a class="btn" href="<?= $memberLink('visits') ?>#visit-<?= $next[ 'id' ] ?>">View details ↗</a>
                </section>
                <?php
                endif;
                    endif;
                    
                    require __DIR__ . '/visit-list.php';
                endif; ?>
            </div>
        </main>
    </body>
</html>
