<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../views/helpers.php';
require __DIR__ . '/../views/icons.php';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
header('Cache-Control: no-store');
header(
    "Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'",
);

$_SESSION['token'] ??= bin2hex(random_bytes(32));
try {
    (new SiteController(new Database()))->dispatch();
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    echo 'Suwasewana is temporarily unavailable.';
}
