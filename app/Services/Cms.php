<?php

final class Cms
{
    public const TABS = [
        'pages' => 'Pages', 'blocks' => 'Content blocks', 'media' => 'Media',
        'faqs' => 'FAQs', 'contacts' => 'Contact details',
    ];

    // Preserve specialist layouts without allowing database values to select arbitrary PHP files.
    public const BUILTINS = ['home','about','services','caregivers','faq','contact'];

    public const FIELDS = [
        'pages' => ['label'=>70, 'slug'=>30, 'heading'=>90, 'highlight'=>90, 'intro'=>500, 'body'=>12000],
        'blocks' => ['heading'=>150, 'body'=>12000, 'link_label'=>80, 'destination'=>180],
        'media' => ['title'=>120, 'alt_text'=>255],
        'faqs' => ['category'=>48, 'question'=>180, 'answer'=>6000],
        'contacts' => ['label'=>70, 'detail'=>255],
    ];

    /** Template-specific copy remains editable even when a page is recreated. */
    public const COPY = [
        'home' => [
            'eyebrow'=>'Home nursing & elderly care','book'=>'Book a visit','explore'=>'Explore services',
            'badge'=>'Meet our team','services'=>'Our services','services_heading'=>'How can we help?',
            'how'=>'How it works','steps'=>'Planning a visit','first'=>'Choose care',
            'first_text'=>'Pick a service and sign in or create a family account.',
            'second'=>'Find a time','second_text'=>'Choose an available caregiver and share the visit details.',
            'third'=>'Check confirmation','third_text'=>'Follow the request in your dashboard. A visit is scheduled once confirmed.',
            'team'=>'Caregivers','team_heading'=>'Meet the team','footer'=>'Scheduled home visits in Colombo',
            'copyright'=>'Suwasewana Home Care','book_header'=>'Book care',
        ],
        'about' => [
            'explore'=>'Explore services','eyebrow'=>'Our approach','story'=>'It starts with your routine.',
            'first_text'=>'A morning wash, a walk after lunch, or a quiet hour with a familiar face. Every household has its own rhythm.',
            'second_text'=>'Choose the kind of help you want, see the cost before you book and pick a time with a caregiver who offers that service. You can arrange a visit for yourself or someone in your family.',
            'faq'=>'How booking works','services'=>'Services','team'=>'Caregivers','duration'=>'Per visit',
            'callout'=>'Who will visit?','button'=>'Meet our caregivers',
        ],
        'faq'=>['prompt'=>'Need help with a specific visit?', 'button'=>'Contact Us','search'=>'Search questions'],
        'contact'=>['faq'=>'Read common questions','form'=>'Send a message','button'=>'Send message',
            'privacy'=>'Please leave out private medical details. This form is for non-urgent enquiries.'],
        'services'=>['title'=>'Home visits','search'=>'Find a service','team'=>'View caregivers','book'=>'Book a visit'],
        'caregivers'=>['all'=>'All caregivers','next'=>'Next visit','empty'=>'No open hours right now'],
    ];

    public static function copy(array $page): array
    {
        $defaults = self::COPY[$page['slug'] ?? 'home'] ?? [];
        return array_replace($defaults, json_decode($page['copy_fields'] ?? '{}', true) ?: []);
    }

    public function __construct(private Database $db, private CmsModel $model) {}

    private function text(mixed $value, string $key, int $max, bool $required = true): string
    {
        $value = is_string($value) ? trim($value) : '';
        if (($required && $value === '') || preg_match_all('/./us', $value) > $max) {
            throw new DomainException('Check the ' . str_replace('_', ' ', $key) . ' field.');
        }
        return $value;
    }

    public function save(string $type, int $id, array $input): void
    {
        $this->db->transaction(function () use ($type, $id, $input) {
            $old = $id ? $this->model->find($type, $id, true) : [];
            if ($id && $input['action'] === 'delete') {
                $this->model->delete($type, $id);
                if ($type === 'media') {
                    $this->model->removeUpload($old['filename']);
                }
                return;
            }
            if (($input['action'] ?? '') !== 'save') {
                throw new DomainException('Choose a valid action.');
            }
            $fields = [];
            foreach (self::FIELDS[$type] as $key => $length) {
                $optional = in_array($key, ['highlight','intro','body','destination','link_label'], true);
                $fields[$key] = $this->text($input[$key] ?? '', $key, $length, !$optional);
            }
            if ($type !== 'media') {
                $fields['published'] = (int) isset($input['published']);
                $fields['position'] = max(0, min(9999, (int) ($input['position'] ?? 100)));
            }
            if (in_array($type, ['pages','blocks'], true)) {
                $fields['media_id'] = (int) ($input['media_id'] ?? 0) ?: null;
            }
            if ($type === 'pages') {
                $slug = $fields['slug'];
                if (!preg_match('/^[a-z][a-z0-9-]{0,29}$/D', $slug)
                    || in_array($slug, ['book','login','register','dashboard'], true)) {
                    throw new DomainException('Use a unique lowercase page address with letters, numbers and hyphens.');
                }
                if ($old && $slug !== $old['slug'] && (in_array($old['slug'], self::BUILTINS) || in_array($slug, self::BUILTINS))) {
                    throw new DomainException('Built-in page addresses are fixed.');
                }
                $fields['listed'] = (int) isset($input['listed']);
                $copy = [];
                foreach (self::COPY[$slug] ?? [] as $key => $default) {
                    $copy[$key] = $this->text($input['copy'][$key] ?? $default, $key, 1200, false);
                }
                $fields['copy_fields'] = json_encode($copy, JSON_THROW_ON_ERROR);
            }
            if ($type === 'blocks') {
                $fields['page_id'] = (int) ($input['page_id'] ?? 0);
                $url = $fields['destination'];
                if (($fields['link_label'] === '') !== ($url === '')
                    || ($url && !preg_match('/^\?page=[a-z][a-z0-9-]*$/D', $url) && !$this->website($url))) {
                    throw new DomainException('Enter both a button label and a valid HTTPS or ?page= link, or leave both blank.');
                }
            }
            if ($type === 'contacts') {
                $kind = $fields['kind'] = $input['kind'] ?? '';
                $valid = match ($kind) {
                    'Email' => filter_var($fields['detail'], FILTER_VALIDATE_EMAIL),
                    'Phone' => preg_match('/^\+?[0-9 ()-]{7,30}$/D', $fields['detail']),
                    'Website' => $this->website($fields['detail']),
                    'Text' => true,
                    default => false,
                };
                if (!$valid) throw new DomainException('Check the detail and its contact type.');
            }
            if ($type === 'media') {
                $previous = $old['filename'] ?? null;
                $fields['filename'] = Images::upload($this->db, $previous, true)
                    ?? throw new DomainException('Choose an image.');
                if ($previous && $previous !== $fields['filename']) {
                    $this->model->removeUpload($previous);
                }
            }
            $this->model->persist($type, $id, $fields);
        });
    }

    private function website(string $url): bool
    {
        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL);
    }
}
