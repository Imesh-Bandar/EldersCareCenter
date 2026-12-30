<?php
final class AdminController
{
    public function __construct(private Database $db) {}

    public function show(Portal $portal, array $user, string $message): void
    {
        $db = $this->db;
        $sections = [
            'overview' => 'Overview',
            'users' => 'Users',
            'caregivers' => 'Caregivers',
            'services' => 'Services',
            'bookings' => 'Bookings',
            'inbox' => 'Inbox',
            'cms' => 'Website studio',
        ];
        $labels = [
            'users' => 'user',
            'caregivers' => 'caregiver',
            'services' => 'service',
            'bookings' => 'booking',
        ];
        $area = $_GET['area'] ?? 'overview';
        if (!isset($sections[$area])) {
            $area = 'overview';
        }
        $admin = new Admin($db, $user, $area);
        if ($area === 'cms') {
            (new CmsController($db))->show(compact('sections','user','message'));
            return;
        }
        $id = (int) ($_GET['id'] ?? 0);
        $editing = isset($_GET['id']) && !in_array($area, ['overview', 'inbox'], true);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
                exit('Session expired. Reload and try again.');
            }
            try {
                $action = $_POST['action'] ?? '';
                if ($area === 'inbox' && $action === 'review') {
                    (new PublicModel($db))->review($id);
                    header('Location: ' . linkTo('inbox'));
                    exit;
                }
                if ($action === 'status') {
                    $portal->submit('status');
                } else {
                    $admin->save($id, $action);
                }
                $_SESSION['message'] = match ($action) {
                    'delete' => 'Record deleted.',
                    'status' => 'Visit updated.',
                    default => 'Changes saved.',
                };
                header('Location: ' . linkTo($area));
                exit();
            } catch (DomainException $ex) {
                $message = $ex->getMessage();
            } catch (PDOException $ex) {
                $message = match ((int) ($ex->errorInfo[1] ?? 0)) {
                    1062 => 'That email, service name or appointment time is already in use.',
                    1451 => 'This record has linked bookings. Keep it for the visit history.',
                    1452 => 'The selected record no longer exists.',
                    default => throw $ex,
                };
            }
        }
        $r = [];
        if ($editing && $id) {
            try {
                $r = $admin->record($id);
            } catch (DomainException $ex) {
                $editing = false;
                $message = $ex->getMessage();
            }
        }
        $overview = $area === 'overview';
        $kind = $overview ? 'bookings' : $area;
        $title = $editing ? ($id ? 'Edit ' : 'Add ') . $labels[$area] : $sections[$area];

        $model = new AdminModel($db, $area);
        $filter = $_GET['filter'] ?? '';
        $data = compact(
            'user',
            'message',
            'title',
            'sections',
            'labels',
            'area',
            'kind',
            'id',
            'overview',
            'editing',
            'filter',
        );
        if ($area === 'inbox') {
            $data['enquiries'] = (new PublicModel($db))->inbox();
        } elseif ($editing) {
            $data += $this->form($model, $area, $r);
        } else {
            $rows = $model->listing();
            foreach ($rows as &$row) {
                $row['canDelete'] = $kind !== 'users' || $row['id'] != $user['id'];
                $row['canConfirm'] = $kind === 'bookings' && strtotime($row['starts']) > time();
            }
            unset($row);
            $data['rows'] = $rows;
            if ($overview) {
                $data['counts'] = ['bookings' => count($rows)] + $model->totals();
                $data['statuses'] = array_count_values(array_column($rows, 'status'));
            }
        }
        View::render('admin', $data);
    }

    /** Only load option lists for the form being displayed. */
    private function form(AdminModel $model, string $area, array $r): array
    {
        $catalog = new CatalogModel($this->db);
        $retry = ($_POST['action'] ?? '') === 'save';
        $values = $retry ? $_POST : $r;
        unset($values['password_hash'], $values['password']);
        $data = compact('retry', 'values');
        if ($area === 'caregivers') {
            $data['skills'] = $retry
                ? $_POST['skills'] ?? []
                : array_column($catalog->qualifications($r['id'] ?? 0), 'id');
            $data['offerings'] = $model->allServices();
        }
        if ($area === 'bookings') {
            $data['families'] = $model->families();
            $data['offerings'] = $catalog->services($r['service'] ?? 0);
            $data['options'] = $model->appointmentOptions($r['slot'] ?? 0);
            foreach ($data['options'] as &$slot) {
                if ($slot['id'] == ($r['slot'] ?? 0)) {
                    $slot['qualified'] .= ',' . $r['service'];
                }
            }
        }
        unset($r['password_hash']);
        return $data + compact('r');
    }
}
