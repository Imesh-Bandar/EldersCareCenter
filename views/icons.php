<?php
function icon($key)
{
    $path = [
        'cms' => 'M2 4h20v16H2z M2 9h20 M9 9v11 M5 6.5h1',
        'inbox' => 'M2 5h20v14H2z M2 5l10 8 10-8',
        'history' => 'M3 12a9 9 0 1 0 3-7L3 8M3 3v5h5M12 7v6l4 2',
        'overview' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'users' => 'M4 21v-2a8 6 0 0 1 16 0v2 M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        'caregivers' => 'M12 21C-9 7 8 -2 12 7C16 -2 33 7 12 21Z M5 12h4l2-3 2 6 2-3h4',
        'services' => 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
        'bookings' => 'M3 5h18v16H3z M7 3v4 M17 3v4 M3 10h18 M7 15h4',
    ][$key];
    return '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path d="' .
        $path .
        '"/></svg>';
}
