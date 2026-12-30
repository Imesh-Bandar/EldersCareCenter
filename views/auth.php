<?php $new = $page === 'register'; ?>
<div class="signin">
    <div class="welcome"><small>Colombo · Home visits</small><h1>In good<br>hands.</h1></div>
<form class="panel" method="post">
    <?php token(); ?>
    <small><?= $bookingIntent ? 'Sign in to book a visit' : 'Suwasewana home care' ?></small>
    <h2><?= $new ? 'Create account' : 'Welcome back' ?></h2>
    <?php if ($new): ?>
    <label>Full name
        <input name="name" required maxlength="90">
    </label>
    <?php endif; ?>
    <label>Email
        <input type="email" name="email" required maxlength="180">
    </label>
    <label>Password
        <input type="password" name="password" minlength="8" maxlength="72" required>
    </label>
    <button name="action" value="<?= $page ?>"><?= $new ? 'Register' : 'Sign in' ?> ↗</button>
    <a class="link" href="?page=<?= $new ? 'login' : 'register' ?>"><?= $new ? 'Sign in instead' : 'Create a family account' ?></a>
</form>
</div>
