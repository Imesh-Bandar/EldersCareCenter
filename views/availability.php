<section>
    <div class="tools">
        <h2>Publish a one-hour visit</h2>
    </div>
    <form method="post" class="publish">
        <?php token(); ?>
        <label>Date
            <input type="date" name="date" required min="<?= date('Y-m-d') ?>">
        </label>
        <label>Start time<select name="hour">
                <?php for ($h = 0; $h < 24; $h++): ?>
            <option value="<?= sprintf('%02d', $h) ?>" <?= $h === 9 ? 'selected' : '' ?>><?= date('g:i a', strtotime("$h:00")) ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <button name="action" value="publish" class="btn">Add one hour</button>
    </form>
</section>
<section>
    <div class="tools">
        <h2>Schedule · <?= $open ?> open</h2>
        <input id="search" type="search" placeholder="Search schedule" aria-label="Search schedule">
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($hours as $s):
                $t = strtotime($s['starts']); ?>
            <tr>
                <td><?= date('D, j M Y', $t) ?></td>
                <td><?= date('g:i a', $t) ?> – <?= date('g:i a', $t + 3600) ?></td>
                <td><span class="pill <?= $s['status'] ? 'Requested' : 'Confirmed' ?>"><?= $s[ 'status' ] ? 'Reserved' : 'Open' ?></span></td>
                <td>
                    <?php if (!$s['status']): ?>
                    <form method="post">
                        <?php token(); ?>
                        <input type="hidden" name="slot" value="<?= $s[ 'id' ] ?>">
                        <button name="action" value="withdraw">Withdraw</button>
                    </form>
                    <?php else: ?>Booked
                    <?php endif; ?>
                </td>
            </tr>
            <?php
            endforeach; ?>
        </tbody>
    </table>
    <p id="empty" <?= $hours ? 'hidden' : '' ?>>No matching hours.</p>
</section>
