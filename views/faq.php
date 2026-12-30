<?php require __DIR__.'/intro.php'; ?>
<section class="questions">
    <div>
        <label><?= e($copy['search']) ?><input type="search" id="faq-search" placeholder="Try “reschedule”"></label>
        <p><?= e($copy['prompt']) ?></p>
        <a class="link" href="?page=contact"><?= e($copy['button']) ?> ↗</a>
    </div>
    <div>
        <?php foreach ($questions as $q): ?>
        <details>
            <summary><small><?= e($q['category']) ?></small><?= e($q['question']) ?></summary>
            <p><?= e($q['answer']) ?></p>
        </details>
        <?php endforeach; ?>
        <p class="no-results" role="status" <?= $questions ? 'hidden' : '' ?>>No matching questions. Try a shorter search.</p>
    </div>
</section>

