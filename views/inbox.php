<section>
    <div class="tools">
        <h2>Contact messages (<?= count($enquiries) ?>)</h2>
        <input type="search" id="search" placeholder="Search messages" aria-label="Search messages">
    </div>
    <?php foreach ($enquiries as $item): ?>
    <article class="visit">
        <div><strong><?= e($item['name']) ?></strong><sub><?= e($item['email']) ?></sub></div>
        <div><?= e($item['topic']) ?><sub><?= when($item['created_at']) ?></sub></div>
        <span class="pill <?= $item['reviewed'] ? 'Completed' : 'Requested' ?>"><?= $item['reviewed'] ? 'Reviewed' : 'New' ?></span>
        <details>
            <summary>Read message</summary>
            <p><?= nl2br(e($item['message'])) ?></p>
            <a class="btn" href="mailto:<?= e($item['email']) ?>">Reply by email ↗</a>
        </details>
        <?php if (!$item['reviewed']): ?>
        <form method="post" action="<?= linkTo('inbox', $item['id']) ?>">
            <?php token(); ?>
            <button name="action" value="review">Mark reviewed</button>
        </form>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
    <p id="empty" <?= $enquiries ? 'hidden' : '' ?>>No messages found.</p>
</section>
