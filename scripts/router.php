<?php

// Router untuk PHP built-in server: file statis disajikan langsung,
// lainnya lewat front controller CodeIgniter.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$public = __DIR__ . '/../public';

if ($path !== '/' && is_file($public . $path)) {
    return false;
}

require $public . '/index.php';