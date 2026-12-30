<?php

/** Only published content is returned to anonymous visitors. */
final class PublicModel
{
    public function __construct(private Database $db) {}

    public function questions(): array
    {
        return $this->db->run('SELECT id, category, question, answer FROM faqs WHERE published = 1 ORDER BY position,id');
    }

    /** Keep qualified staff visible even if their last open hour was just booked. */
    public function directory(): array
    {
        return $this->db->run(
            "SELECT u.id, u.name, u.specialty, u.photo, v.id AS service, v.name AS offering,
                    MIN(open_hours.starts) AS next_hour
             FROM users u
             JOIN skills k ON k.caregiver = u.id
             JOIN services v ON v.id = k.service AND v.active = 1
             LEFT JOIN (
                 SELECT s.caregiver, s.starts FROM slots s
                 LEFT JOIN bookings b ON b.reserved = s.id
                 WHERE s.published = 1 AND s.starts > NOW() AND b.id IS NULL
             ) open_hours ON open_hours.caregiver = u.id
             WHERE u.role = 'caregiver'
             GROUP BY u.id, v.id ORDER BY u.name, v.id"
        );
    }

    public function receive(string $name, string $email, string $topic, string $message): void
    {
        $this->db->run(
            'INSERT INTO enquiries (name, email, topic, message) VALUES (?, ?, ?, ?)',
            [$name, $email, $topic, $message]
        );
    }

    // Only the authenticated administrator controller calls these two methods.
    public function inbox(): array
    {
        return $this->db->run('SELECT * FROM enquiries ORDER BY reviewed, created_at DESC, id DESC');
    }

    public function review(int $id): void
    {
        $this->db->run('UPDATE enquiries SET reviewed = 1 WHERE id = ?', [$id], true);
    }
}
