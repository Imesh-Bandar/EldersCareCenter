<?php
final class ImageModel
{
    public function __construct(private Database $db) {}

    public function store(array $params): array
    {
        return $this->db->run('INSERT INTO images VALUES(?,?,?,?)', $params);
    }

    // A private photo can only be read by its owner or an administrator.
    public function visible(string $filename, ?array $user): ?array
    {
        return $this->db->run(
            'SELECT mime,content FROM images WHERE filename=? AND (is_public=1 OR ?=1 OR filename=?)',
            [$filename, (int) (($user['role'] ?? '') === 'admin'), $user['photo'] ?? null],
        )[0] ?? null;
    }
}
