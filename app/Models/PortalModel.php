<?php
/** Account and booking persistence. All visit changes use guarded writes. */
final class PortalModel
{
    public function __construct(private Database $db) {}

    public function register(array $params): array
    {
        return $this->db->run('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)', $params);
    }

    public function byEmail(array $params): array
    {
        return $this->db->run('SELECT * FROM users WHERE email=?', $params);
    }

    public function reschedule(array $params): array
    {
        return $this->db->run(
            "UPDATE bookings b JOIN slots oldslot ON oldslot.id=b.slot
            JOIN slots target ON target.id=? JOIN skills k ON k.caregiver=target.caregiver AND k.service=b.service
            JOIN services v ON v.id=b.service AND v.active=1
            SET b.slot=target.id,b.status='Requested'
            WHERE b.family=? AND b.id=? AND b.status IN ('Confirmed','Requested')
            AND oldslot.starts>NOW() AND target.starts>NOW() AND target.published=1 AND target.id<>oldslot.id",
            $params,
        );
    }

    public function book(array $params): array
    {
        return $this->db->run(
            "INSERT INTO bookings(family,patient,phone,address,notes,slot,service,price)
            SELECT ?,?,?,?,?,s.id,v.id,v.rate FROM slots s JOIN skills k ON k.caregiver=s.caregiver
            JOIN services v ON v.id=k.service WHERE s.id=? AND v.id=? AND v.active=1 AND s.published=1 AND s.starts>NOW()",
            $params,
        );
    }

    public function publish(array $params): array
    {
        return $this->db->run(
            'INSERT INTO slots(caregiver,starts) VALUES(?,?) ON DUPLICATE KEY UPDATE published=1',
            $params,
        );
    }

    public function withdraw(array $params): array
    {
        return $this->db->run(
            'UPDATE slots s LEFT JOIN bookings b ON b.reserved=s.id SET s.published=0
            WHERE s.id=? AND s.caregiver=? AND s.starts>NOW() AND b.id IS NULL',
            $params,
        );
    }

    public function lockProfile(array $params): array
    {
        return $this->db->run('SELECT * FROM users WHERE id=? FOR UPDATE', $params);
    }

    public function updateProfile(array $params): array
    {
        return $this->db->run(
            'UPDATE users SET name=?,email=?,phone=?,address=?,photo=?,password_hash=? WHERE id=?',
            $params,
            true,
        );
    }

    public function deletePhoto(array $params): array
    {
        return $this->db->run('DELETE FROM images WHERE filename=?', $params, true);
    }

    public function transition(string $role, int $id, string $next, int $booking): void
    {
        // Include ownership, visit time and status in the update itself.
        $condition = match ("$role/$next") {
            'admin/Confirmed' => "b.status='Requested' AND s.starts>NOW()",
            'admin/Declined' => "b.status='Requested'",
            'admin/Cancelled' => "b.status='Confirmed'",
            'family/Cancelled'
                => "b.family=$id AND b.status IN ('Requested','Confirmed') AND s.starts>NOW()",
            'caregiver/Completed' => "s.caregiver=$id AND b.status='Confirmed' AND s.starts<=NOW()",
            default => throw new DomainException('Action unavailable.'),
        };
        $this->db->run(
            "UPDATE bookings b JOIN slots s ON s.id=b.slot SET b.status=? WHERE b.id=? AND $condition",
            [$next, $booking],
        );
    }

    // Pending requests reserve time but do not expose patient details to staff.
    public function visits(array $user): array
    {
        $id = (int) $user['id'];
        $where = match ($user['role']) {
            'admin' => '1',
            'family' => "b.family=$id",
            'caregiver' => "s.caregiver=$id AND b.status IN ('Confirmed','Completed')",
            default => '0',
        };
        return $this->db->run("SELECT b.*,s.starts,u.name AS nurse,v.name AS title FROM bookings b
            JOIN slots s ON s.id=b.slot JOIN users u ON u.id=s.caregiver JOIN services v ON v.id=b.service
            WHERE $where ORDER BY s.starts DESC");
    }
}
