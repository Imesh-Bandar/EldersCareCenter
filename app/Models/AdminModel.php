<?php
/** Table and column identifiers come exclusively from the admin allowlist and service field maps. */
final class AdminModel
{
    public readonly string $table;
    private string $scope;
    public function __construct(private Database $db, private string $area)
    {
        [$this->table, $this->scope] = match ($area) {
            'users' => ['users', "role!='caregiver'"],
            'caregivers' => ['users', "role='caregiver'"],
            'services' => ['services', '1'],
            'bookings' => ['bookings', '1'],
            default => ['', '0'],
        };
    }

    public function record(int $id, bool $lock = false): array
    {
        if (!$this->table) {
            throw new DomainException('Choose a section.');
        }
        return $this->db->run(
            "SELECT * FROM $this->table WHERE id=? AND $this->scope" . ($lock ? ' FOR UPDATE' : ''),
            [$id],
        )[0] ?? throw new DomainException('Record no longer available.');
    }

    public function listing(): array
    {
        return match ($this->area) {
            'bookings', 'overview' => $this->db
                ->run("SELECT b.*,v.name serviceName,u.name caregiver,s.starts,f.name account FROM bookings b
        JOIN slots s ON b.slot=s.id JOIN users u ON u.id=s.caregiver JOIN users f ON b.family=f.id
        JOIN services v ON v.id=b.service ORDER BY FIELD(b.status,'Requested','Confirmed','Completed','Cancelled','Declined'),s.starts"),
            'services' => $this->db->run('SELECT * FROM services ORDER BY id DESC'),
            'users' => $this->db->run(
                "SELECT id,name,email,role,photo FROM users WHERE role!='caregiver' ORDER BY id DESC",
            ),
            'caregivers' => $this->db
                ->run("SELECT u.id,u.name,u.email,u.photo,u.specialty,GROUP_CONCAT(v.name SEPARATOR ', ') offerings FROM users u
        LEFT JOIN skills k ON k.caregiver=u.id LEFT JOIN services v ON v.id=k.service WHERE u.role='caregiver' GROUP BY u.id ORDER BY u.id DESC"),
        };
    }

    public function delete(int $id): void
    {
        if ($this->area === 'caregivers') {
            $this->db->run('DELETE FROM skills WHERE caregiver=?', [$id], true);
            $this->db->run('DELETE FROM slots WHERE caregiver=?', [$id], true);
        }
        if ($this->area === 'services') {
            $this->db->run('DELETE FROM skills WHERE service=?', [$id], true);
        }
        $this->db->run("DELETE FROM $this->table WHERE id=?", [$id]);
    }

    public function persist(int $id, array $data): int
    {
        $set = implode('=?,', array_keys($data)) . '=?';
        if ($id) {
            $this->db->run(
                "UPDATE $this->table SET $set WHERE id=?",
                [...array_values($data), $id],
                true,
            );
        } else {
            $this->db->run("INSERT INTO $this->table SET $set", array_values($data));
            $id = $this->db->lastId();
        }
        return $id;
    }

    public function hasBookings(array $params): array
    {
        return $this->db->run('SELECT id FROM bookings WHERE family=? LIMIT 1', $params);
    }

    public function lockFamily(array $params): array
    {
        return $this->db->run("SELECT id FROM users WHERE id=? AND role='family' FOR UPDATE", $params);
    }

    public function lockSlot(array $params): array
    {
        return $this->db->run(
            'SELECT s.starts>NOW() future,s.published,v.rate,v.active,k.service qualified FROM slots s
            JOIN services v ON v.id=? LEFT JOIN skills k ON k.caregiver=s.caregiver AND k.service=v.id
            WHERE s.id=? FOR UPDATE',
            $params,
        );
    }

    public function clearSkills(array $params): array
    {
        return $this->db->run('DELETE FROM skills WHERE caregiver=?', $params, true);
    }

    public function assignSkill(array $params): array
    {
        return $this->db->run('INSERT INTO skills VALUES(?,?)', $params);
    }

    public function publish(array $params): array
    {
        return $this->db->run(
            'INSERT INTO slots(caregiver,starts) VALUES(?,?) ON DUPLICATE KEY UPDATE published=1',
            $params,
        );
    }

    public function deletePhoto(array $params): array
    {
        return $this->db->run('DELETE FROM images WHERE filename=?', $params, true);
    }

    public function totals(): array
    {
        return $this->db->run("SELECT
            (SELECT COUNT(*) FROM users WHERE role='caregiver') caregivers,
            (SELECT COUNT(*) FROM services WHERE active=1) services,
            (SELECT COUNT(*) FROM users WHERE role!='caregiver') users")[0];
    }

    public function allServices(): array
    {
        return $this->db->run('SELECT id,name FROM services');
    }

    public function families(): array
    {
        return $this->db->run("SELECT id,name,email FROM users WHERE role='family' ORDER BY name");
    }

    public function appointmentOptions(int $current): array
    {
        return $this->db->run(
            'SELECT s.id,s.starts,u.name,GROUP_CONCAT(k.service) qualified
             FROM slots s JOIN users u ON u.id=s.caregiver
             LEFT JOIN skills k ON k.caregiver=s.caregiver
             LEFT JOIN bookings b ON b.reserved=s.id
             WHERE (s.published=1 AND s.starts>NOW() AND b.id IS NULL) OR s.id=?
             GROUP BY s.id,u.id ORDER BY s.starts',
            [$current],
        );
    }
}
