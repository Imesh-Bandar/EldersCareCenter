<div class="studio-nav">
    <?php foreach (Cms::TABS as $key => $label): ?>
        <a href="<?= linkTo('cms') ?>&amp;type=<?= $key ?>" <?= $key === $type ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</div>
<?php if ($editing): ?>
<form class="editor" method="post" enctype="multipart/form-data">
    <?php token(); ?>
    <section class="fields">
        <h2><?= e(Cms::TABS[$type]) ?></h2>
        <?php if ($type === 'blocks'): ?>
            <label class="wide">Page<select name="page_id" required>
                <?php foreach ($pages as $key => $label): ?>
                    <option value="<?= $key ?>" <?= ($values['page_id'] ?? 0) == $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        <?php endif; ?>
        <?php if ($type === 'contacts'): ?>
            <label>Contact type<select name="kind">
                <?php foreach (['Text','Email','Phone','Website'] as $kind): ?>
                    <option <?= ($values['kind'] ?? '') === $kind ? 'selected' : '' ?>><?= $kind ?></option>
                <?php endforeach; ?>
            </select></label>
        <?php endif; ?>
        <?php foreach (Cms::FIELDS[$type] as $key => $max):
            $long = $max > 350;
            $required = !in_array($key, ['intro','body','highlight','link_label','destination']);
            $caption = ['slug'=>'Page address','intro'=>'Introduction','alt_text'=>'Image description','highlight'=>'Heading accent','destination'=>'Link (https://… or ?page=…)'][$key] ?? ucfirst(str_replace('_',' ',$key)); ?>
            <label class="<?= $long ? 'wide' : '' ?>"><?= e($caption) ?>
                <?php if ($long): ?>
                    <textarea name="<?= $key ?>" maxlength="<?= $max ?>" <?= $required ? 'required' : '' ?>><?= e($values[$key] ?? '') ?></textarea>
                <?php else: ?>
                    <input name="<?= $key ?>" maxlength="<?= $max ?>" value="<?= e($values[$key] ?? '') ?>"
                        <?= $required ? 'required' : '' ?>
                        <?= $key === 'slug' && $id && in_array($values['slug'], Cms::BUILTINS) ? 'readonly' : '' ?>>
                <?php endif; ?>
                <?php if ($key === 'slug'): ?><sub>Use lowercase letters, numbers and hyphens. Built-in addresses select their original layout.</sub><?php endif; ?>
            </label>
        <?php endforeach; ?>
        <?php if ($copy): ?>
        <details class="wide"><summary>Page sections and button text</summary>
            <?php foreach ($copy as $key=>$value): ?>
            <label><?= e(ucfirst(str_replace('_',' ',$key))) ?>
                <textarea name="copy[<?= e($key) ?>]" maxlength="1200"><?= e($value) ?></textarea>
            </label>
            <?php endforeach; ?>
        </details>
        <?php endif; ?>
    </section>
    <section class="upload">
        <?php if ($type === 'media'): ?>
            <h2>Public image</h2>
            <img id="preview" <?= isset($values['filename']) ? 'src="'.e(photo($values['filename'])).'"' : 'hidden' ?> alt="Image preview">
            <label><?= $id ? 'Replace image' : 'Upload image' ?><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?= $id ? '' : 'required' ?>></label>
            <sub>JPEG, PNG or WebP up to 2 MB. Replacing an image updates every page using it.</sub>
        <?php else: ?>
            <h2>Publication</h2>
            <label><input type="checkbox" name="published" <?= ($values['published'] ?? true) ? 'checked' : '' ?>> Published</label>
            <?php if ($type === 'pages'): ?>
            <label><input type="checkbox" name="listed" <?= ($values['listed'] ?? true) ? 'checked' : '' ?>> Show in navigation</label>
            <?php endif; ?>
            <label>Display order<input type="number" min="0" max="9999" name="position" value="<?= (int)($values['position'] ?? 100) ?>"></label>
            <?php if (in_array($type,['pages','blocks'])): ?>
            <label>Image<select name="media_id" id="media-picker">
                <option value="">No image</option>
                <?php foreach ($media as $item): ?>
                <option value="<?= $item['id'] ?>" data-src="<?= e(photo($item['filename'])) ?>" <?= ($values['media_id'] ?? '') == $item['id'] ? 'selected' : '' ?>><?= e($item['title']) ?></option>
                <?php endforeach; ?>
            </select></label>
            <img id="preview" alt="Selected image" hidden>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <div class="save"><a href="<?= e($base) ?>">Cancel</a><button class="btn" name="action" value="save">Save <?= $singular ?></button></div>
</form>
<?php else: ?>
<section>
    <div class="tools"><h2><?= Cms::TABS[$type] ?> (<?= count($rows) ?>)</h2>
        <input id="search" type="search" aria-label="Search records" placeholder="Search records">
    </div>
    <div class="table"><table><thead><tr><th>Title</th><th>Details</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $row):
        $url = $base.'&id='.$row['id'];
        $live = $row['published'] ?? true;
        $img = $row['filename'] ?? $media[$row['media_id'] ?? 0]['filename'] ?? '';
        $description = match($type) {
            'pages' => '?page='.$row['slug'], 'blocks'=>$pages[$row['page_id']], 'media'=>$row['alt_text'],
            'faqs'=>$row['category'], 'contacts'=>$row['detail'],
        }; ?>
        <tr>
            <td><a href="<?= e($url) ?>" class="person">
                <?php if ($img): ?><img src="<?= e(photo($img)) ?>" alt=""><?php endif; ?>
                <?= e($row['label'] ?? $row['heading'] ?? $row['title'] ?? $row['question']) ?>
            </a></td>
            <td><?= e($description) ?></td>
            <td><span class="pill <?= $live ? 'Confirmed' : 'Requested' ?>"><?= $live ? 'Published' : 'Draft' ?></span></td>
            <td><div class="actions">
                <?php if ($type === 'pages' && $live): ?><a href="?page=<?= e($row['slug']) ?>">View ↗</a><?php endif; ?>
                <a href="<?= e($url) ?>">Edit</a>
                <form method="post" action="<?= e($url) ?>" class="delete" data-type="<?= $type ?>"><?php token(); ?>
                    <button name="action" value="delete">Delete</button>
                </form>
            </div></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <p id="empty" <?= $rows ? 'hidden' : '' ?>>No matching records.</p>
</section>
<?php endif; ?>
