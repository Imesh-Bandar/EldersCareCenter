<?php
function photo($name)
{
    if (!$name) {
        return 'assets/home.png';
    }
    return str_starts_with($name, 'img-')
        ? '?image=' . rawurlencode($name)
        : 'assets/' . rawurlencode($name);
}
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function token()
{
    echo '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}
function when($s)
{
    return date('D, j M Y · g:i a', strtotime($s));
}
function linkTo($area, $id = null)
{
    return '?page=dashboard&area=' . $area . ($id === null ? '' : '&id=' . $id);
}

