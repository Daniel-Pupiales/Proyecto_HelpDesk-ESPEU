<?php

declare(strict_types=1);

/**
 * Router para el servidor web integrado de PHP:
 *   php -S 0.0.0.0:8000 -t public public/router.php
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$filePath = __DIR__ . $uriPath;

// Si es un archivo estático existente (CSS, JS, imágenes QR, api/activos.php), servirlo directo
if ($uriPath !== '/' && is_file($filePath)) {
    return false;
}

// Si la ruta pertenece a la API REST (/api/...), delegar al front controller API
if (str_starts_with($uriPath, '/api/')) {
    $_GET['route'] = substr($uriPath, 4);
    require __DIR__ . '/api/index.php';
    return true;
}

return false;
