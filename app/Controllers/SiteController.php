<?php
final class SiteController
{
    public function __construct(private Database $db) {}

    public function dispatch(): void
    {
        $page = $_GET['page'] ?? 'home';
        if (!is_string($page)) $page = '';
        $message = $_SESSION['message'] ?? '';
        unset($_SESSION['message']);
        $db = $this->db;
        $catalog = new CatalogModel($db);
        $user = $catalog->currentUser((int) ($_SESSION['uid'] ?? 0));
        $role = $user['role'] ?? 'guest';
        $portal = new Portal($db, $user);
        // Private photos are served only to the owner or an administrator.
        if (isset($_GET['image'])) {
            $img = (new ImageModel($db))->visible($_GET['image'], $user);
            if (!$img) {
                http_response_code(404);
                exit();
            }
            header('X-Content-Type-Options: nosniff');
            header('Content-Type: ' . $img['mime']);
            echo $img['content'];
            exit();
        }
        if (
            $role === 'admin' &&
            in_array($page, ['dashboard', 'book']) &&
            ($_POST['action'] ?? '') !== 'logout'
        ) {
            (new AdminController($db))->show($portal, $user, $message);
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
                exit('Session expired. Reload and try again.');
            }
            try {
                $action = $_POST['action'] ?? '';
                if ($page === 'contact' && $action === 'enquire') {
                    if (!$catalog->isPublished('contact')) throw new DomainException('Contact form unavailable.');
                    if (time() - ($_SESSION['lastEnquiry'] ?? 0) < 20) {
                        throw new DomainException('Please wait 20 seconds before submitting another message.');
                    }
                    (new Enquiry(new PublicModel($db)))->submit($_POST);
                    $_SESSION['lastEnquiry'] = time();
                    $_SESSION['enquirySent'] = true;
                    header('Location: ?page=contact');
                    exit;
                }
                $page = $portal->submit($action);
                // Redirect after successful writes to prevent duplicate form submissions.
                $section = match ($action) {
                    'profile' => 'profile',
                    'publish', 'withdraw' => 'availability',
                    'book', 'reschedule' => 'visits',
                    'status' => ($_GET['area'] ?? '') === 'history' ? 'history' : 'visits',
                    default => '',
                };
                if ($section) {
                    $_SESSION['message'] = match ($action) {
                        'profile' => 'Profile saved.',
                        'publish' => 'Availability added.',
                        'withdraw' => 'Hour withdrawn.',
                        'book' => 'Visit requested.',
                        'reschedule' => 'New time requested.',
                        'status' => 'Visit updated.',
                    };
                }
                header('Location: ?page=' . $page . ($section ? '&area=' . $section : ''));
                exit();
            } catch (DomainException $ex) {
                $message = $ex->getMessage();
            } catch (PDOException $ex) {
                if ((int) ($ex->errorInfo[1] ?? 0) !== 1062) {
                    throw $ex;
                }
                $message = 'That email or time slot is already in use.';
            }
        }
        if ($page === 'book') {
            if (isset($_GET['service'])) {
                $_SESSION['preferredStaff'] = (int) ($_GET['staff'] ?? 0);
            }
            $_SESSION['service'] = (int) ($_GET['service'] ?? ($_SESSION['service'] ?? 1));
            if ($user && $role !== 'family') {
                $page = 'dashboard';
            }
        }
        if (!$user && in_array($page, ['dashboard', 'book'])) {
            $page = 'login';
        }
        if ($user && in_array($page, ['dashboard', 'book'])) {
            (new MemberController($catalog))->show($portal, $user, $page, $message);
            return;
        }
        (new PublicController($db))->show($page, $user, $message);
    }
}
