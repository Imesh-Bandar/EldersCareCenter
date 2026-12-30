<form method="post" class="panel">
    <?php token(); ?><small>One hour · Colombo time</small>
    <h2>Book a visit</h2>
    <label>Service<select name="service" id="service" required>
            <?php foreach ($services as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $service == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> · Rs. <?= $s['rate'] ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php if ($preferred): ?>
    <a href="?page=book&amp;service=<?= $service ?>">Show all caregivers for this service ↗</a>
    <?php endif; ?>
    <?php if (!$slots): ?>
    <p>No open visits. Please check again later or choose another service.</p>
    <?php else: ?>
    <label>Time and caregiver<select name="slot" required><option value="">Select an available visit</option>
            <?php foreach ($slots as $s): ?>
            <option value="<?= $s['id'] ?>" <?= ($form['slot'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= when($s['starts']) ?> · <?= e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <output id="chosen" aria-live="polite"></output>
    <label>Who needs care?
        <input name="patient" value="<?= e($form['patient'] ?? '') ?>" maxlength="90" required>
    </label>
    <label>Contact phone
        <input name="phone" type="tel" value="<?= e($form['phone'] ?? ($user['phone'] ?? '')) ?>" maxlength="24" required>
    </label>
    <label>Visit address
        <input name="address" value="<?= e($form['address'] ?? ($user['address'] ?? '')) ?>" maxlength="255" required>
    </label>
    <label>Arrival instructions (optional)<textarea name="notes" maxlength="500"><?= e($form['notes'] ?? '') ?></textarea></label>
    <button class="btn" name="action" value="book">Request visit ↗</button>
    <?php endif; ?>
</form>
