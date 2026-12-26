<?php

/**
 * Routeur pour le serveur intégré de PHP (php -S) en production (Railway).
 *  - Fichier statique existant (assets React, favicon…) → servi tel quel
 *  - Sinon → Symfony (API /api/* + fallback SPA via SpaController)
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false; // le serveur PHP renvoie le fichier demandé
}

require __DIR__ . '/index.php';
