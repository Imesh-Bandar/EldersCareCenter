<?php

final class CmsController
{
    public function __construct(private Database $db) {}

    public function show(array $data): void
    {
        if ($data['user']['role'] !== 'admin') {
            http_response_code(403);
            exit;
        }
        $model = new CmsModel($this->db);
        $type = $_GET['type'] ?? 'pages';
        if (!isset(Cms::TABS[$type])) $type = 'pages';
        $id = max(0, (int) ($_GET['id'] ?? 0));
        $editing = isset($_GET['id']);
        $base = linkTo('cms') . '&type=' . $type;
        $values = [];
        $message = $data['message'];
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
                    http_response_code(403);
                    exit('Session expired. Please reload.');
                }
                (new Cms($this->db, $model))->save($type, $id, $_POST);
                $_SESSION['message'] = $_POST['action'] === 'delete' ? 'Record deleted.' : 'Changes saved.';
                header('Location: ' . $base);
                exit;
            }
            if ($id) $values = $model->find($type, $id);
        } catch (DomainException | PDOException $error) {
            $message = $error instanceof DomainException ? $error->getMessage() : match ((int) ($error->errorInfo[1] ?? 0)) {
                1062 => 'This page address already exists.',
                1451 => 'This image is in use. Unlink it from pages and blocks first.',
                1452 => 'The selected page or image is no longer available.',
                default => throw $error,
            };
            $editing = ($_POST['action'] ?? '') === 'save';
            if ($editing) {
                $values = $_POST + ['published'=>0, 'listed'=>0];
                if ($id) $values += $model->find($type, $id);
            }
        }

        $rows = $model->listing($type);
        $pages = array_column($model->listing('pages'), 'label', 'id');
        $media = array_column($model->listing('media'), null, 'id');
        $copy = $type === 'pages' && $id ? ($values['copy'] ?? Cms::copy($values)) : [];
        $singular = ['pages'=>'page','blocks'=>'block','faqs'=>'FAQ','media'=>'image','contacts'=>'contact'][$type];
        $title = $editing ? ($id ? 'Edit ' : 'Add ') . $singular : 'Website studio';
        $area = 'cms';
        View::render('admin', compact('area','type','title','singular','editing','base','id','rows',
            'pages','media','values','copy','message') + $data);
    }
}
