<?php

declare(strict_types=1);

$chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$interdits = [
    '/app/',
    '/config/',
    '/database/',
    '/tests/',
    '/tools/',
    '/.git/',
    '/bootstrap.php',
    '/router.php',
    '/ARCHITECTURE.md',
];

foreach ($interdits as $interdit) {
    if ($chemin === rtrim($interdit, '/') || str_starts_with($chemin, $interdit)) {
        http_response_code(403);
        exit('Accès interdit.');
    }
}

$fichier = __DIR__ . $chemin;

if ($chemin !== '/' && is_file($fichier)) {
    return false;
}

require __DIR__ . '/index.php';
