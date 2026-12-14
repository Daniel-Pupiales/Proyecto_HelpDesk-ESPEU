<?php

declare(strict_types=1);

/**
 * Endpoint directo compatible con /api/activos.php?codigo=ACT-...
 * Útil para escáneres ópticos USB/Bluetooth o integraciones directas.
 */
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require dirname(__DIR__, 2) . '/config/app.php';

use App\Controllers\ActivoController;
use App\Helpers\Response;

try {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $controller = new ActivoController();

    if ($method === 'GET') {
        $controller->index();
    } elseif ($method === 'POST') {
        $controller->store();
    } else {
        Response::error('Método HTTP no permitido en este recurso.', 405);
    }
} catch (\Throwable $e) {
    error_log('[HelpDesk activos.php] ' . $e->getMessage());
    Response::error('Error interno al procesar la solicitud de activos.', 500);
}
