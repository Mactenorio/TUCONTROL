<?php

// Only the presentation tunnel reaches this listener; the public connection is HTTPS.
$_SERVER['HTTPS'] = 'on';
if (($_SERVER['HTTP_HOST'] ?? '') === 'web') {
    $_SERVER['HTTP_HOST'] = 'tucontrolhn.loca.lt';
    $_SERVER['SERVER_NAME'] = 'tucontrolhn.loca.lt';
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/tucontrol' || $path === '/tucontrol/') {
    $_SERVER['REQUEST_URI'] = '/entrar';
}
$file = realpath(getcwd().'/'.rawurldecode($path ?: '/'));
if ($file && str_starts_with($file, getcwd().DIRECTORY_SEPARATOR) && is_file($file)
    && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
    return false;
}
require getcwd().'/index.php';
