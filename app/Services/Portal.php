<?php
/** Authentication, profile updates and visit actions for the current session. */
final class Portal
{
    private PortalModel $model;

    public function __construct(private Database $db, private ?array $user)
    {
        $this->model = new PortalModel($db);
    }

    public function visits(): array
    {
        return $this->model->visits($this->user);
    }

    private function field(string $key, int $limit = 90): string
    {
        $v = trim($_POST[$key] ?? '');
        if ($v === '' || strlen($v) > $limit) {
            throw new DomainException("Please check the $key field.");
        }
        return $v;
    }

    // Never trust a role or account ID supplied in a form.
    public function submit(string $action): string
    {
        $db = $this->db;
        $id = $this->user['id'] ?? 0;
        $role = $this->user['role'] ?? 'guest';
        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            return 'home';
        }
        if (in_array($action, ['login', 'register'], true)) {
            $email = $this->field('email', 180);
            $password = $_POST['password'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Enter a valid email address.');
            }
            if ($action === 'register') {
                if (strlen($password) < 8 || strlen($password) > 72) {
                    throw new DomainException('Use 8 to 72 bytes for your password.');
                }
                $this->model->register([
                    $this->field('name'),
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
            }
            $account = $this->model->byEmail([$email])[0] ?? null;
            if (!$account || !password_verify($password, $account['password_hash'])) {
                throw new DomainException('Check your email and password.');
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = $account['id'];
            return isset($_SESSION['service']) && $account['role'] === 'family' ? 'book' : 'dashboard';
        }
        if ($action === 'profile' && in_array($role, ['family', 'caregiver'])) {
            $this->profile($id);
        } elseif ($role === 'family' && $action === 'reschedule') {
            // Change the slot atomically so a conflict leaves the original booking intact.
            $this->model->reschedule([$this->field('slot'), $id, $this->field('booking')]);
        } elseif ($role === 'family' && $action === 'book') {
            $phone = $this->field('phone', 24);
            if (
                !preg_match('/^\+?[0-9 ()-]+$/', $phone) ||
                strlen(preg_replace('/\D/', '', $phone)) < 7
            ) {
                throw new DomainException('Enter a contact number with at least seven digits.');
            }
            $this->model->book([
                $id,
                $this->field('patient'),
                $phone,
                $this->field('address', 255),
                substr($_POST['notes'] ?? '', 0, 500),
                $this->field('slot'),
                $this->field('service'),
            ]);
            unset($_SESSION['service'], $_SESSION['preferredStaff']);
        } elseif ($role === 'caregiver' && $action === 'publish') {
            $date = $this->field('date');
            $hour = $this->field('hour');
            if (
                !preg_match('/^\d{4}-\d\d-\d\d$/', $date) ||
                !preg_match('/^([01]\d|2[0-3])$/', $hour) ||
                date('Y-m-d', strtotime($date)) !== $date ||
                strtotime("$date $hour:00") <= time()
            ) {
                throw new DomainException('Choose a future hour.');
            }
            $this->model->publish([$id, "$date $hour:00:00"]);
        } elseif ($role === 'caregiver' && $action === 'withdraw') {
            $this->model->withdraw([$this->field('slot'), $id]);
        } elseif ($action === 'status' && $id) {
            $next = $this->field('status');
            $this->model->transition($role, $id, $next, (int) $this->field('booking'));
        } else {
            throw new DomainException('Please sign in with the appropriate account.');
        }
        return 'dashboard';
    }

    private function profile(int $id): void
    {
        $db = $this->db;
        $db->transaction(function () use ($db, $id) {
            $old = $this->model->lockProfile([$id])[0];
            $name = $this->field('name');
            $email = $this->field('email', 180);
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $password = $_POST['password'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($address) > 255) {
                throw new DomainException('Check the email and address.');
            }
            if (
                $phone !== '' &&
                (!preg_match('/^\+?[0-9 ()-]{7,24}$/', $phone) ||
                    strlen(preg_replace('/\D/', '', $phone)) < 7)
            ) {
                throw new DomainException('Enter a valid phone number.');
            }
            if (
                ($email !== $old['email'] || $password !== '') &&
                !password_verify($_POST['current'] ?? '', $old['password_hash'])
            ) {
                throw new DomainException('Enter your current password to change email or password.');
            }
            if (
                $password !== '' &&
                (strlen($password) < 8 ||
                    strlen($password) > 72 ||
                    $password !== ($_POST['repeat'] ?? ''))
            ) {
                throw new DomainException('Enter matching passwords of 8 to 72 bytes.');
            }
            $photo = Images::upload($db, $old['photo'], $old['role'] === 'caregiver');
            $this->model->updateProfile([
                $name,
                $email,
                $phone,
                $address,
                $photo,
                $password === '' ? $old['password_hash'] : password_hash($password, PASSWORD_DEFAULT),
                $id,
            ]);
            if ($old['photo'] && $old['photo'] !== $photo) {
                $this->model->deletePhoto([$old['photo']]);
            }
        });
        session_regenerate_id(true);
    }
}
