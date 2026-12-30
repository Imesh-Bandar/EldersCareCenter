<?php
/** Admin-only operations. Table names and record scopes come from this allowlist. */
final class Admin
{
    private AdminModel $model;

    public function __construct(private Database $db, array $actor, private string $area)
    {
        if ($actor['role'] !== 'admin') {
            throw new DomainException('Administrator access required.');
        }
        $this->actor = $actor;
        $this->model = new AdminModel($db, $area);
    }

    private array $actor;

    public function record(int $id, bool $lock = false): array
    {
        return $this->model->record($id, $lock);
    }

    private function field(string $key, int $max = 90, bool $optional = false): string
    {
        $value = trim($_POST[$key] ?? '');
        if ((!$optional && $value === '') || strlen($value) > $max) {
            throw new DomainException("Check the $key field (up to $max bytes).");
        }
        return $value;
    }

    private function account(array $old): array
    {
        $role = $this->area === 'caregivers' ? 'caregiver' : $this->field('role');
        if ($this->area === 'users' && !in_array($role, ['family', 'admin'])) {
            throw new DomainException('Invalid role.');
        }
        if (
            $old &&
            $old['role'] !== $role &&
            ($old['id'] == $this->actor['id'] || $this->model->hasBookings([$old['id']]))
        ) {
            throw new DomainException('Your own role and accounts with visits cannot be reassigned.');
        }
        $email = $this->field('email', 180);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Check the email address.');
        }
        $data = ['name' => $this->field('name'), 'email' => $email, 'role' => $role];
        $pass = $_POST['password'] ?? '';
        if (!$old || $pass !== '') {
            if (strlen($pass) < 8 || strlen($pass) > 72) {
                throw new DomainException('Use an 8–72 byte password.');
            }
            $data['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        if ($role === 'caregiver') {
            $data['specialty'] = $this->field('specialty', 120);
        }
        return $data;
    }

    private function service(): array
    {
        $rate = $this->field('rate');
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $rate)) {
            throw new DomainException('Check the hourly rate.');
        }
        return [
            'name' => $this->field('name'),
            'description' => $this->field('description', 350),
            'rate' => $rate,
            'active' => (int) isset($_POST['active']),
        ];
    }

    // Lock the chosen hour while checking qualifications, price and visit status.
    private function booking(array $old): array
    {
        $data = [
            'family' => (int) $this->field('family'),
            'service' => (int) $this->field('service'),
            'slot' => (int) $this->field('slot'),
            'patient' => $this->field('patient'),
            'address' => $this->field('address', 255),
            'phone' => $this->field('phone', 24),
            'notes' => $this->field('notes', 500, true),
            'status' => $this->field('status'),
        ];
        if (
            !preg_match('/^\+?[0-9 ()-]+$/', $data['phone']) ||
            strlen(preg_replace('/\D/', '', $data['phone'])) < 7
        ) {
            throw new DomainException('Enter a valid phone number.');
        }
        if (!$this->model->lockFamily([$data['family']])) {
            throw new DomainException('Choose a family account.');
        }
        $slot = $this->model->lockSlot([$data['service'], $data['slot']])[0] ?? null;
        $same = $old && $old['slot'] == $data['slot'] && $old['service'] == $data['service'];
        if (
            !$slot ||
            (!$slot['published'] && in_array($data['status'], ['Confirmed', 'Requested'])) ||
            (!$same && (!$slot['qualified'] || !$slot['active'] || !$slot['future']))
        ) {
            throw new DomainException('Choose an available hour and a qualified caregiver.');
        }
        $status = $data['status'];
        if (
            !in_array($status, ['Requested', 'Confirmed', 'Completed', 'Cancelled', 'Declined'], true) ||
            ($status === 'Completed' && $slot['future']) ||
            (!$slot['future'] &&
                in_array($status, ['Requested', 'Confirmed']) &&
                $status !== ($old['status'] ?? ''))
        ) {
            throw new DomainException('That status does not match the visit time.');
        }
        $data['price'] = $old && $old['service'] == $data['service'] ? $old['price'] : $slot['rate'];
        return $data;
    }

    private function schedule(int $id): void
    {
        $skills = array_unique(array_map('intval', $_POST['skills'] ?? []));
        if (!$skills) {
            throw new DomainException('Select at least one service.');
        }
        $this->model->clearSkills([$id]);
        foreach ($skills as $skill) {
            $this->model->assignSkill([$id, $skill]);
        }
        if (!empty($_POST['starts'])) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $_POST['starts']);
            if (
                !$date ||
                $date->format('Y-m-d\TH:00') !== $_POST['starts'] ||
                $date->getTimestamp() <= time()
            ) {
                throw new DomainException('Choose a future time on the hour.');
            }
            $this->model->publish([$id, $date->format('Y-m-d H:i:s')]);
        }
    }

    // Keep the record, associated image and caregiver schedule in one transaction.
    public function save(int $id, string $action): void
    {
        if (!$this->model->table) {
            throw new DomainException('Choose a section.');
        }
        $this->db->transaction(function () use ($id, $action) {
            $old = $id ? $this->record($id, true) : [];
            $prior = $old['photo'] ?? null;
            $image = null;
            if ($action === 'delete' && $id) {
                if ($this->model->table === 'users' && $id == $this->actor['id']) {
                    throw new DomainException('You cannot delete your own account.');
                }
                $this->model->delete($id);
            } elseif ($action === 'save') {
                $data = match ($this->model->table) {
                    'users' => $this->account($old),
                    'services' => $this->service(),
                    'bookings' => $this->booking($old),
                };
                $data['photo'] = $image = Images::upload(
                    $this->db,
                    $prior,
                    in_array($this->area, ['services', 'caregivers']),
                );
                $id = $this->model->persist($id, $data);
                if ($this->area === 'caregivers') {
                    $this->schedule($id);
                }
            } else {
                throw new DomainException('Unknown action.');
            }
            if ($prior && $prior !== $image) {
                $this->model->deletePhoto([$prior]);
            }
        });
    }
}
