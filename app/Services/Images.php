<?php
/** Inspect uploaded bytes before storing them with an opaque image identifier. */
final class Images
{
    public static function upload(Database $db, ?string $old, bool $public): ?string
    {
        $file = $_FILES['photo'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return isset($_POST['remove']) ? null : $old;
        }
        if ($file['error'] || $file['size'] > 2097152) {
            throw new DomainException('Choose an image up to 2 MB.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (
            !$info ||
            !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) ||
            $info[0] * $info[1] > 16000000
        ) {
            throw new DomainException('Choose a JPEG, PNG or WebP up to 16 megapixels.');
        }
        $name = 'img-' . bin2hex(random_bytes(16));
        (new ImageModel($db))->store([
            $name,
            $info['mime'],
            file_get_contents($file['tmp_name']),
            (int) $public,
        ]);
        return $name;
    }
}
