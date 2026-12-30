<?php

/** SQL identifiers come only from this map and the service's field definitions. */
final class CmsModel
{
    private const TABLES = [
        'pages' => 'site_pages', 'blocks' => 'cms_blocks', 'media' => 'cms_media',
        'faqs' => 'faqs', 'contacts' => 'contact_details',
    ];

    public function __construct(private Database $db) {}

    public function listing(string $type): array
    {
        $table = self::TABLES[$type];
        $order = $type === 'media' ? 'id DESC' : 'position, id';
        return $this->db->run("SELECT * FROM $table ORDER BY $order");
    }

    public function find(string $type, int $id, bool $lock = false): array
    {
        $table = self::TABLES[$type];
        return $this->db->run("SELECT * FROM $table WHERE id=?" . ($lock ? ' FOR UPDATE' : ''), [$id])[0]
            ?? throw new DomainException('This record no longer exists.');
    }

    public function persist(string $type, int $id, array $fields): void
    {
        $table = self::TABLES[$type];
        $set = implode('=?, ', array_keys($fields)) . '=?';
        if ($id) {
            $this->db->run("UPDATE $table SET $set WHERE id=?", [...array_values($fields), $id], true);
        } else {
            $this->db->run("INSERT INTO $table SET $set", array_values($fields));
        }
    }

    public function delete(string $type, int $id): void
    {
        $table = self::TABLES[$type];
        $this->db->run("DELETE FROM $table WHERE id=?", [$id]);
    }

    public function removeUpload(string $filename): void
    {
        if (str_starts_with($filename, 'img-')) {
            $this->db->run('DELETE FROM images WHERE filename=? AND is_public=1', [$filename]);
        }
    }

    public function published(): array
    {
        return $this->db->run(
            'SELECT p.*, m.filename, m.alt_text FROM site_pages p
             LEFT JOIN cms_media m ON m.id=p.media_id WHERE p.published=1 ORDER BY p.position,p.id'
        );
    }

    public function blocks(int $page): array
    {
        return $this->db->run(
            'SELECT b.*,m.filename,m.alt_text FROM cms_blocks b LEFT JOIN cms_media m ON m.id=b.media_id
             WHERE b.page_id=? AND b.published=1 ORDER BY b.position,b.id', [$page]
        );
    }

    public function contacts(): array
    {
        return $this->db->run('SELECT * FROM contact_details WHERE published=1 ORDER BY position,id');
    }
}
