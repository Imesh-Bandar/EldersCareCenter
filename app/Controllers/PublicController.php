<?php

final class PublicController
{
    public function __construct(private Database $db) {}

    public function show(string $page, ?array $user, string $message): void
    {
        $model = new PublicModel($this->db);
        $catalog = new CatalogModel($this->db);
        $cms = new CmsModel($this->db);
        $live = array_column($cms->published(), null, 'slug');
        $navigation = array_column(array_filter($live, fn($item) => $item['listed']), 'label', 'slug');
        $content = $live[$page] ?? null;
        $auth = in_array($page, ['login','register'], true);

        // Never build a template path from the submitted slug.
        if ($auth) {
            $template = 'auth';
            $title = $page === 'register' ? 'Create account' : 'Sign in';
        } elseif ($content) {
            $template = in_array($page, Cms::BUILTINS, true) ? $page : 'custom';
            $title = $content['label'];
        } else {
            http_response_code(404);
            $template = 'missing';
            $title = 'Page unavailable';
            $page = 'missing';
        }
        $data = compact('page','user','message','navigation','title','content','template','live');
        $data['bookingIntent'] = isset($_SESSION['service']);
        $data['copy'] = $content ? Cms::copy($content) : [];
        $data['siteCopy'] = Cms::copy($live['home'] ?? []);
        $data['blocks'] = $content ? $cms->blocks($content['id']) : [];
        $data['contacts'] = $cms->contacts();

        if (in_array($page, ['home', 'about', 'services', 'caregivers'], true)) {
            $data['services'] = $catalog->services();
            $data['team'] = $catalog->team();
        }
        if ($page === 'faq') {
            $data['questions'] = $model->questions();
        }
        if ($page === 'contact') {
            $data['topics'] = Enquiry::TOPICS;
            $data['form'] = array_filter(array_intersect_key($_POST, array_flip(['name','email','topic','message'])), 'is_string');
            $data['sent'] = !empty($_SESSION['enquirySent']);
            unset($_SESSION['enquirySent']);
        }
        if (in_array($page, ['services', 'caregivers'], true)) {
            $staff = $byService = [];
            foreach ($model->directory() as $row) {
                $id = $row['id'];
                $staff[$id] ??= $row + ['offers' => []];
                $staff[$id]['offers'][$row['service']] = $row['offering'];
                $byService[$row['service']][] = $row;
            }
            $data += compact('staff', 'byService');
        }
        View::render('layout', $data);
    }
}

