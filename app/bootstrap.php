<?php
// Resolve only application classes from the directories below.
spl_autoload_register(static function (string $class): void {
    if (!preg_match('/^[A-Za-z]+$/', $class)) {
        return;
    }
    foreach (['Core', 'Models', 'Services', 'Controllers'] as $directory) {
        $path = __DIR__ . "/$directory/$class.php";
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});
date_default_timezone_set('Asia/Colombo');
