<?php

final class Enquiry
{
    public const TOPICS = ['Choosing care', 'My booking', 'Availability', 'My account', 'Other'];

    public function __construct(private PublicModel $model) {}

    public function submit(array $input): void
    {
        $fields = [];
        foreach (['name' => 90, 'email' => 180, 'topic' => 50, 'message' => 2000] as $key => $limit) {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if ($value === '' || preg_match_all('/./us', $value) > $limit) {
                throw new DomainException("Please check the $key field.");
            }
            $fields[$key] = $value;
        }
        if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Please enter a valid email address.');
        }
        if (!in_array($fields['topic'], self::TOPICS, true)) {
            throw new DomainException('Please choose a topic.');
        }
        $this->model->receive($fields['name'], $fields['email'], $fields['topic'], $fields['message']);
    }
}
