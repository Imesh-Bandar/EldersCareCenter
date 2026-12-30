<?php
$inputField = function($key, $label, $type = 'text', $attrs = 'required') use ($values) {

    $value = $key === 'password' ? '' : $values[$key] ?? '';
    echo '<label>' . e($label) . '<input type="' . $type . '" name="' . $key . '" value="' . e($value) . '" ' . $attrs . '></label>';
};
$chosen = function ($field, $val) use ($values) {
    return ($values[$field] ?? null) == $val ? 'selected' : '';
};
?>
<form class="editor" method="post" enctype="multipart/form-data">
    <?php token(); ?>
    <section class="fields">
        <h2><?= ucfirst($labels[$area]) ?> details</h2>
        <?php if (in_array($area, ['users', 'caregivers'])):
            $inputField('name', 'Full name');
            $inputField('email', 'Email', 'email');
            $inputField(
                'password',
                $id ? 'New password (optional)' : 'Password',
                'password',
                'minlength="8" maxlength="72" autocomplete="new-password" ' . ($id ? '' : 'required'),
            );
            if ($area === 'users'): ?>
        <label>Role<select name="role"><option value="family">Family</option><option value="admin"
                    <?= $chosen('role', 'admin') ?>>Administrator</option></select>
        </label>
        <?php else:
                $inputField('specialty', 'Specialty');

                ?>
        <fieldset>
            <legend>Qualified services</legend>
            <?php foreach ($offerings as $v): ?>
            <label>
                <input type="checkbox" name="skills[]" value="<?= $v['id'] ?>" <?= in_array($v['id'], $skills) ? 'checked' : '' ?>><?= e($v['name']) ?>
            </label>
            <?php endforeach; ?>
        </fieldset>
        <?php $inputField('starts', 'Add an available hour (optional)', 'datetime-local', 'step="3600"');
        endif;
        elseif ($area === 'services'):

            $inputField('name', 'Service name');
            $inputField('rate', 'Hourly rate (Rs.)', 'number', 'min="0" step=".01" required');
            ?>
        <label class="wide">Description<textarea name="description" required
                maxlength="350"><?= e($values['description'] ?? '') ?></textarea></label>
        <label>
            <input type="checkbox" name="active" <?= $values['active'] ?? !$id && !$retry ? 'checked' : '' ?>>Visible on website
        </label>
        <?php
        else:
             ?>
        <label>Family account<select name="family" required><option value="">Choose family</option>
                <?php foreach ($families as $f): ?>
            <option value="<?= $f['id'] ?>" <?= $chosen('family', $f['id']) ?>><?= e($f['name'] . ' · ' . $f['email']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php
        $inputField('patient', 'Patient name');
        $inputField('phone', 'Phone', 'tel');
        $inputField('address', 'Visit address');
        ?>
        <label>Service<select name="service" required><option value="">Choose service</option>
                <?php foreach ($offerings as $v): ?>
            <option value="<?= $v['id'] ?>" <?= $chosen('service', $v['id']) ?>><?= e($v['name']) ?> · Rs. <?= $r && $r['service'] == $v['id'] ? $r['price'] : $v['rate'] ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Visit status<select name="status">
                <?php foreach (
                    ['Requested', 'Confirmed', 'Completed', 'Declined', 'Cancelled']
                    as $status
                ): ?>
            <option <?= $chosen('status', $status) ?>><?= $status ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="wide">Caregiver and time<select name="slot" required><option value="">Choose an
                    available hour</option>
                <?php foreach ($options as $s): ?>
                <option data-services="<?= e($s['qualified']) ?>" value="<?= $s['id'] ?>" <?= $chosen('slot', $s['id']) ?>><?= when($s['starts']) ?> ·
                    <?= e($s['name']) ?></option>
                <?php
                endforeach; ?>
            </select><sub id="availability"></sub></label>
        <label class="wide">Arrival instructions<textarea name="notes" maxlength="500"><?= e($values['notes'] ?? '') ?></textarea>
        </label>
        <?php
        endif; ?>
    </section>
    <section class="upload">
        <h2>Image</h2>
        <p><?= in_array($area, ['services', 'caregivers']) ? 'Shown on the public website' : 'Only visible to administrators' ?></p>
        <img id="preview" <?= !empty($r['photo']) ? 'src="' . photo($r['photo']) . '"' : 'hidden' ?> alt="Image preview">
        <label>Upload image
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </label>
        <sub>JPEG, PNG or WebP · 2 MB max</sub>
        <?php if (!empty($r['photo'])): ?>
        <label>
            <input type="checkbox" name="remove">Remove image
        </label>
        <?php endif; ?>
    </section>
    <div class="save">
        <a href="<?= linkTo($area) ?>">Cancel</a>
        <button class="btn" name="action" value="save">Save <?= $labels[$area] ?></button>
    </div>
</form>
