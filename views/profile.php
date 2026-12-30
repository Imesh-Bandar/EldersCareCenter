<form class="editor" method="post" enctype="multipart/form-data">
    <?php token(); ?>
    <section class="fields">
        <h2>Personal information</h2>
        <label>Full name
            <input name="name" required maxlength="90" value="<?= e($user['name']) ?>">
        </label>
        <label>Email
            <input type="email" name="email" required maxlength="180" value="<?= e($user['email']) ?>">
        </label>
        <label>Phone
            <input type="tel" name="phone" maxlength="24" value="<?= e($user['phone']) ?>">
        </label>
        <label><?= $family ? 'Default visit address' : 'Address' ?>
            <input name="address" maxlength="255" value="<?= e($user['address']) ?>">
        </label>
        <?php if (!$family): ?>
        <div class="wide"><strong><?= e($user['specialty']) ?></strong>
            <sub>Qualified services · <?= e($specialties) ?></sub>
        </div>
        <?php endif; ?>
        <h2>Account security</h2>
        <label class="wide">Current password
            <input type="password" autocomplete="current-password" name="current"><sub>Required to change your
                email or password.</sub>
        </label>
        <label>New password
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password">
        </label>
        <label>Repeat password
            <input type="password" name="repeat" autocomplete="new-password">
        </label>
    </section>
    <section class="upload">
        <h2>Profile photo</h2>
        <p><?= $family ? 'Visible to you and administrators.' : 'Your name and photo appear on the public team page.' ?></p>
        <img id="preview" <?= !empty($user['photo']) ? 'src="' . photo($user['photo']) . '"' : 'hidden' ?> alt="Profile preview">
        <label>Upload photo
            <input name="photo" type="file" accept="image/png,image/jpeg,image/webp">
        </label><sub>PNG, JPEG or WebP · 2 MB max</sub>
        <?php if ($user['photo']): ?>
        <label>
            <input type="checkbox" name="remove">Remove photo
        </label>
        <?php endif; ?>
    </section>
    <div class="save">
        <button name="action" value="profile" class="btn">Save profile</button>
    </div>
</form>
