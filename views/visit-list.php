<section>
    <div class="tools">
        <h2><?= $area === 'overview' ? 'Visit summary' : count($rows) . (count($rows) === 1 ? ' visit' : ' visits') ?></h2>
        <?php if ($area === 'overview'): ?>
        <a href="<?= $memberLink('history') ?>">Booking history ↗</a>
        <?php else: ?>
        <input type="search" placeholder="Search visits" aria-label="Search visits" id="search">
        <select id="filter" aria-label="Filter by status"><option value="">All statuses</option>
            <?php foreach (
                array_unique(array_column($rows, 'status'))
                as $status
            ): ?>
            <option><?= $status ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
    </div>
    <?php foreach ($rows as $v):
         ?>
    <article class="visit" id="visit-<?= $v['id'] ?>" data-status="<?= $v['status'] ?>">
        <div class="person"><i><?= icon('caregivers') ?></i>
            <div><strong><?= e($v['title']) ?> · #<?= $v['id'] ?></strong><sub><?= when($v['starts']) ?></sub></div>
        </div>
        <div><?= e($v['patient']) ?><sub>with <?= e($v['nurse']) ?></sub></div>
        <span class="pill <?= $v['status'] ?>"><?= $v['status'] ?></span>
        <details>
            <summary>Visit details</summary>
            <p><?= e($v['address']) ?> · <?= e($v['phone']) ?> · Rs. <?= e($v['price']) ?></p><?= e($v['notes']) ?>
            <?php if ($v['canChange']): ?>
            <form method="post">
                <?php token(); ?>
                <input type="hidden" name="booking" value="<?= $v['id'] ?>">
                <label>Request a different hour<select name="slot" required><option value="">Select an
                            available visit</option>
                        <?php foreach (($available[$v['service']] ?? []) as $s): ?>
            <option value="<?= $s['id'] ?>"><?= when($s['starts']) ?> · <?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <sub>Changing time releases the original hour and requires approval again.</sub>
                <button class="btn" name="action" value="reschedule">Reschedule</button>
            </form>
            <?php endif; ?>
        </details>
        <?php if ($v['canChange'] || $v['canComplete']): ?>
        <form method="post" class="decision">
            <?php token(); ?>
            <input type="hidden" name="booking" value="<?= $v[ 'id' ] ?>">
            <input type="hidden" name="action" value="status">
            <button name="status" value="<?= $family ? 'Cancelled' : 'Completed' ?>"><?= $family ? 'Cancel visit' : 'Mark complete' ?></button>
        </form>
        <?php endif; ?>
    </article>
    <?php
    endforeach; ?>
    <p id="empty" <?= $rows ? 'hidden' : '' ?>>No matching visits.</p>
</section>
