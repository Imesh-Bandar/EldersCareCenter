<?php
/** Read models for the home page and visit forms. */
final class CatalogModel
{
    public function __construct(private Database $db) {}

    public function isPublished(string $slug): bool
    {
        return (bool) $this->db->run('SELECT id FROM site_pages WHERE slug=? AND published=1', [$slug]);
    }

    public function currentUser(int $id): ?array
    {
        return $this->db->run(
            'SELECT id,name,role,email,photo,phone,address,specialty FROM users WHERE id=?',
            [$id],
        )[0] ?? null;
    }

    public function services(int $include = 0): array
    {
        return $this->db->run('SELECT * FROM services WHERE active=1 OR id=? ORDER BY id', [$include]);
    }

    public function team(): array
    {
        return $this->db->run("SELECT id,name,photo,specialty FROM users WHERE role='caregiver'");
    }

    public function hours(int $staff): array
    {
        return $this->db->run(
            'SELECT s.id,s.starts,b.status FROM slots s LEFT JOIN bookings b ON b.reserved=s.id
             WHERE s.caregiver=? AND s.published=1 AND s.starts>NOW() ORDER BY s.starts',
            [$staff],
        );
    }

    public function qualifications(int $staff): array
    {
        return $this->db->run(
            'SELECT id,name FROM services JOIN skills ON service=id WHERE caregiver=?',
            [$staff],
        );
    }

    /** Group open hours once, even when a family has multiple upcoming visits. */
    public function available(): array
    {
        $options = [];
        $rows = $this->db->run(
            'SELECT k.service,s.id,s.starts,u.name,s.caregiver FROM slots s
             JOIN users u ON u.id=s.caregiver
             JOIN skills k ON k.caregiver=u.id
             JOIN services v ON v.id=k.service
             LEFT JOIN bookings b ON b.reserved=s.id
             WHERE s.starts>NOW() AND s.published=1 AND b.id IS NULL AND v.active=1
             ORDER BY s.starts,u.name',
        );
        foreach ($rows as $row) {
            $options[$row['service']][] = $row;
        }
        return $options;
    }
}
