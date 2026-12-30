<dl class="contact-details">
<?php foreach ($contacts as $item):
    $href = match ($item['kind']) {
        'Phone' => 'tel:'.preg_replace('/[^+0-9]/', '', $item['detail']),
        'Email' => 'mailto:'.$item['detail'],
        'Website' => $item['detail'],
        default => null,
    }; ?>
    <div><dt><?= e($item['label']) ?></dt>
        <dd><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($item['detail']) ?></a>
            <?php else: ?><?= e($item['detail']) ?><?php endif; ?></dd>
    </div>
<?php endforeach; ?>
</dl>
