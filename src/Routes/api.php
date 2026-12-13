<?php

declare(strict_types=1);

use App\Config\DatabaseConnection;
use App\Controllers\ActivoController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ReporteController;
use App\Controllers\TicketController;
use App\Controllers\UsuarioController;
use App\Helpers\Response;

/**
 * Resuelve la ruta relativa de la API independientemente de si el proyecto
 * corre en un subdirectorio de XAMPP (/Espe/PROYECTO_WEB2/public/api/...)
 * o en la raíz de un VirtualHost / servidor PHP integrado (/api/...).
 */
function resolveApiRoute(): string
{
    if (!empty($_GET['route'])) {
        return '/' . ltrim((string) $_GET['route'], '/');
    }

    if (!empty($_SERVER['PATH_INFO'])) {
        return '/' . ltrim((string) $_SERVER['PATH_INFO'], '/');
    }

    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $pos = strpos($uriPath, '/api/');
    if ($pos !== false) {
        $sub = substr($uriPath, $pos + 4);
        if (str_starts_with($sub, '/index.php')) {
            $sub = substr($sub, 10);
        }
        return '/' . ltrim($sub, '/');
    }

    return '/';
}

try {
    // Evita que advertencias HTML de PHP contaminen las respuestas JSON de la API
    ini_set('display_errors', '0');

    // Asegura configuración de zona horaria y .env desde el inicio
    require dirname(__DIR__, 2) . '/config/app.php';

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $route = rtrim(resolveApiRoute(), '/');
    if ($route === '') {
        $route = '/';
    }

    // Salud del sistema y conexión MongoDB
    if ($method === 'GET' && $route === '/health') {
        DatabaseConnection::ping();
        Response::success([
            'status' => 'ok',
            'mongodb' => 'connected',
            'timestamp' => date('c'),
        ], 'API HelpDesk ESPEU operativa.', 200);
    }

    // Autenticación
    if ($route === '/auth/login' && $method === 'POST') {
        (new AuthController())->login();
    }
    if ($route === '/auth/logout' && $method === 'POST') {
        (new AuthController())->logout();
    }
    if ($route === '/auth/me' && $method === 'GET') {
        (new AuthController())->me();
    }

    // Usuarios y Técnicos
    if ($route === '/usuarios' && $method === 'GET') {
        (new UsuarioController())->index();
    }
    if ($route === '/tecnicos' && $method === 'GET') {
        (new UsuarioController())->tecnicos();
    }
    if ($route === '/usuarios' && $method === 'POST') {
        (new UsuarioController())->store();
    }
    if (preg_match('#^/usuarios/([a-fA-F0-9]{24})$#', $route, $m) && $method === 'PUT') {
        (new UsuarioController())->update($m[1]);
    }
    if (preg_match('#^/usuarios/([a-fA-F0-9]{24})/estado$#', $route, $m) && ($method === 'PATCH' || $method === 'PUT')) {
        (new UsuarioController())->toggleStatus($m[1]);
    }

    // Activos y Códigos QR
    if ($route === '/activos' && $method === 'GET') {
        (new ActivoController())->index();
    }
    if ($route === '/activos' && $method === 'POST') {
        (new ActivoController())->store();
    }
    if (preg_match('#^/activos/codigo/([^/]+)$#', $route, $m) && $method === 'GET') {
        (new ActivoController())->showByCodigo(urldecode($m[1]));
    }
    if (preg_match('#^/activos/([a-fA-F0-9]{24})/qr$#', $route, $m) && $method === 'GET') {
        (new ActivoController())->downloadQr($m[1]);
    }
    if (preg_match('#^/activos/([a-fA-F0-9]{24})$#', $route, $m)) {
        if ($method === 'GET') {
            (new ActivoController())->show($m[1]);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            (new ActivoController())->update($m[1]);
        }
        if ($method === 'DELETE') {
            (new ActivoController())->destroy($m[1]);
        }
    }

    // Tickets y SLA
    if ($route === '/tickets' && $method === 'GET') {
        (new TicketController())->index();
    }
    if ($route === '/tickets' && $method === 'POST') {
        (new TicketController())->store();
    }
    if (preg_match('#^/tickets/([a-fA-F0-9]{24})$#', $route, $m)) {
        if ($method === 'GET') {
            (new TicketController())->show($m[1]);
        }
        if ($method === 'DELETE') {
            (new TicketController())->destroy($m[1]);
        }
    }
    if (preg_match('#^/tickets/([a-fA-F0-9]{24})/asignar$#', $route, $m) && ($method === 'PATCH' || $method === 'PUT')) {
        (new TicketController())->assign($m[1]);
    }
    if (preg_match('#^/tickets/([a-fA-F0-9]{24})/estado$#', $route, $m) && ($method === 'PATCH' || $method === 'PUT')) {
        (new TicketController())->changeStatus($m[1]);
    }
    if (preg_match('#^/tickets/([a-fA-F0-9]{24})/comentarios$#', $route, $m) && $method === 'POST') {
        (new TicketController())->addComment($m[1]);
    }

    // Dashboard Analítico (Aggregation Pipelines)
    if ($route === '/dashboard' && $method === 'GET') {
        (new DashboardController())->index();
    }
    if ($route === '/dashboard/mi-resumen' && $method === 'GET') {
        (new DashboardController())->mySummary();
    }

    // Reportes PDF (Dompdf)
    if (preg_match('#^/reportes/ticket/([a-fA-F0-9]{24})/pdf$#', $route, $m) && $method === 'GET') {
        (new ReporteController())->ticketPdf($m[1]);
    }

    Response::error("Endpoint no encontrado: {$method} {$route}", 404);
} catch (\Throwable $e) {
    $config = is_file(dirname(__DIR__, 2) . '/config/app.php')
        ? require dirname(__DIR__, 2) . '/config/app.php'
        : ['app_debug' => false];

    error_log('[HelpDesk API Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    $message = !empty($config['app_debug'])
        ? 'Error interno del servidor: ' . $e->getMessage()
        : 'Error interno del servidor. Contacte al administrador.';

    Response::error($message, 500);
}
