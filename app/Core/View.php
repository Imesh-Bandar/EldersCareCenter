<?php
/** Templates receive only the explicitly selected values, never a database connection. */
final class View
{
    public static function render(string $viewName, array $data): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../../views/' . $viewName . '.php';
    }
}

