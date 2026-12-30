<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $page === 'home' ? 'Suwasewana · Home Nursing & Elderly Care' : e($title).' · Suwasewana' ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/pages.css">
    <script defer src="assets/jquery.js"></script>
    <script defer src="assets/site.js"></script>
</head>
<body class="page-<?= e($page) ?>">
    <header>
        <a href="./" class="brand"><?php require __DIR__ . '/brand.php'; ?></a>
        <button class="menu" aria-expanded="false" aria-controls="navigation">Menu ☰</button>
        <nav id="navigation" aria-label="Main">
            <?php foreach ($navigation as $key => $label): ?>
                <a href="<?= $key === 'home' ? './' : '?page='.$key ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="account">
            <?php if ($user): ?>
                <form method="post">
                    <?php token(); ?>
                    <button class="plain" name="action" value="logout">Sign out</button>
                </form>
                <a class="btn" href="?page=dashboard">Dashboard ↗</a>
            <?php else: ?>
                <a href="?page=login">Sign in</a>
                <a class="btn" href="?page=book"><?= e($siteCopy['book_header']) ?> ↗</a>
            <?php endif; ?>
        </div>
    </header>
    <main>
        <?php if ($message): ?><p role="alert"><?= e($message) ?></p><?php endif; ?>
        <?php require __DIR__ . '/' . $template . '.php'; ?>
        <?php require __DIR__.'/blocks.php'; ?>
    </main>
    <footer>
        <div>
            <a class="brand" href="./"><?php require __DIR__ . '/brand.php'; ?></a>
            <p><?= e($siteCopy['footer']) ?></p>
        </div>
        <div class="footlinks">
            <?php foreach ($navigation as $key => $label): ?>
                <a href="<?= $key === 'home' ? './' : '?page='.$key ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <?php require __DIR__.'/contact-details.php'; ?>
        <div class="copyright">© <?= date('Y') ?> <?= e($siteCopy['copyright']) ?></div>
    </footer>
</body>
</html>

