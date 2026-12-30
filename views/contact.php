<section class="contact">
    <div>
        <small><?= e($title) ?></small>
        <h1><?= e($content['heading']) ?> <?= e($content['highlight']) ?></h1>
        <p><?= e($content['intro']) ?></p>
        <?php if ($content['filename']): ?><img src="<?= e(photo($content['filename'])) ?>" alt="<?= e($content['alt_text']) ?>"><?php endif; ?>
        <?php require __DIR__.'/contact-details.php'; ?>
        <a class="link" href="?page=faq"><?= e($copy['faq']) ?> ↗</a>
    </div>
    <form method="post" class="panel">
        <?php token(); ?>
        <h2><?= e($copy['form']) ?></h2>
        <?php if ($sent): ?><p class="success" role="status">Your message is in our team’s inbox.</p><?php endif; ?>
        <label>Your name<input name="name" autocomplete="name" required maxlength="90" value="<?= e($form['name'] ?? $user['name'] ?? '') ?>"></label>
        <label>Email address<input type="email" name="email" autocomplete="email" required maxlength="180" value="<?= e($form['email'] ?? $user['email'] ?? '') ?>"></label>
        <label>Topic
            <select name="topic" required>
                <option value="">Choose a topic</option>
                <?php foreach ($topics as $topic): ?>
                <option <?= ($form['topic'] ?? '') === $topic ? 'selected' : '' ?>><?= e($topic) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Message<textarea name="message" rows="5" maxlength="2000" required aria-describedby="privacy"><?= e($form['message'] ?? '') ?></textarea></label>
        <p id="privacy"><?= e($copy['privacy']) ?></p>
        <button name="action" value="enquire"><?= e($copy['button']) ?> ↗</button>
    </form>
</section>

