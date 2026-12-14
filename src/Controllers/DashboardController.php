<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\TicketModel;
use App\Services\AnalyticsService;

class DashboardController
{
    public function index(): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $periodo = Validator::sanitizeString($_GET['periodo'] ?? 'semana');
        if (!in_array($periodo, ['semana', 'mes'], true)) {
            $periodo = 'semana';
        }

        $analytics = new AnalyticsService();
        $data = $analytics->getDashboardData($periodo);

        Response::success($data, 'Estadísticas del dashboard obtenidas mediante Aggregation Pipeline.', 200);
    }

    public function mySummary(): never
    {
        $user = AuthMiddleware::handle();
        $ticketModel = new TicketModel();
        $tickets = $ticketModel->findAll(['solicitante_id' => $user['id']]);

        $summary = [
            'total' => count($tickets),
            'abiertos' => 0,
            'en_proceso' => 0,
            'resueltos' => 0,
        ];

        foreach ($tickets as $t) {
            if ($t['estado'] === 'Abierto') {
                $summary['abiertos']++;
            } elseif ($t['estado'] === 'En Proceso') {
                $summary['en_proceso']++;
            } else {
                $summary['resueltos']++;
            }
        }

        Response::success([
            'kpis' => $summary,
            'recientes' => array_slice($tickets, 0, 5),
        ], 'Resumen personal obtenido.', 200);
    }
}
