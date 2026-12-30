<?php
final class MemberController
{
    public function __construct(private CatalogModel $catalog) {}

    public function show(Portal $portal, array $user, string $page, string $message): void
    {
        $role = $user['role'];
        $family = $role === 'family';
        $sections = [
            'overview' => ['Overview', 'overview'],
            'visits' => ['My visits', 'bookings'],
            'history' => ['Booking history', 'history'],
            'availability' => [$family ? 'Book a visit' : 'Availability', 'services'],
            'profile' => ['My profile', 'users'],
        ];
        $area = $page === 'book' ? 'availability' : $_GET['area'] ?? 'overview';
        if (!isset($sections[$area])) {
            $area = 'overview';
        }

        $visits = $portal->visits();
        foreach ($visits as &$visit) {
            $future = strtotime($visit['starts']) > time();
            $visit['canChange'] =
                $family && $future && in_array($visit['status'], ['Confirmed', 'Requested']);
            $visit['canComplete'] = !$family && !$future && $visit['status'] === 'Confirmed';
        }
        unset($visit);
        // Keep unfinished visits actionable for caregivers even after the scheduled hour.
        $active = $history = [];
        foreach ($visits as $v) {
            if (
                in_array($v['status'], ['Confirmed', 'Requested']) &&
                (!$family || strtotime($v['starts']) + 3600 > time())
            ) {
                $active[] = $v;
            } else {
                $history[] = $v;
            }
        }
        $active = array_reverse($active);

        $hours = $family ? [] : $this->catalog->hours($user['id']);
        $open = count(array_filter($hours, fn($s) => !$s['status']));
        $counts = array_count_values(array_column($visits, 'status'));
        $title = $sections[$area][0];

        $stats = [
            ['My visits', count($active), 'bookings', 'visits'],
            $family
                ? ['Awaiting approval', $counts['Requested'] ?? 0, 'history', 'visits']
                : ['Open hours', $open, 'services', 'availability'],
            ['Confirmed', $counts['Confirmed'] ?? 0, 'caregivers', 'visits'],
            ['Completed', $counts['Completed'] ?? 0, 'history', 'history'],
        ];
        $rows = match ($area) {
            'visits' => $active,
            'history' => $history,
            default => array_slice($visits, 0, 5),
        };
        $data = compact(
            'family',
            'role',
            'user',
            'message',
            'area',
            'sections',
            'title',
            'stats',
            'open',
            'hours',
            'rows',
            'active',
        );
        if ($family) {
            $data['available'] = $this->catalog->available();
            $services = $this->catalog->services();
            $service = $_SESSION['service'] ?? 1;
            if (!in_array($service, array_column($services, 'id'))) {
                $service = $services[0]['id'] ?? 0;
            }
            $slots = $data['available'][$service] ?? [];
            // A preference is not a reservation. Only show hours that are still open.
            $preferred = $_SESSION['preferredStaff'] ?? 0;
            if ($preferred && $area === 'availability') {
                $slots = array_filter($slots, fn($slot) => $slot['caregiver'] == $preferred);
            }
            $data['preferred'] = $preferred;
            $form = array_intersect_key(
                $_POST,
                array_flip(['patient', 'phone', 'address', 'slot', 'notes']),
            );
            $data += compact('services', 'service', 'slots', 'form');
        } elseif ($area === 'profile') {
            $data['specialties'] = implode(
                ', ',
                array_column($this->catalog->qualifications($user['id']), 'name'),
            );
        }
        View::render('dashboard', $data);
    }
}
