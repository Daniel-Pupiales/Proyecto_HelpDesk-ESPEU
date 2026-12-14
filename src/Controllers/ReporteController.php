<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\ActivoModel;
use App\Models\TicketModel;
use App\Services\PdfService;

class ReporteController
{
    public function ticketPdf(string $id): never
    {
        $user = AuthMiddleware::handle();

        $ticketModel = new TicketModel();
        $ticket = $ticketModel->findById($id);
        if ($ticket === null) {
            Response::error('Ticket no encontrado para generar el acta PDF.', 404);
        }

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL && ($ticket['solicitante_id'] ?? '') !== $user['id']) {
            Response::error('No tiene permisos para descargar el acta de este ticket.', 403);
        }

        $activoModel = new ActivoModel();
        $activo = !empty($ticket['activo_id'])
            ? $activoModel->findById((string) $ticket['activo_id'])
            : null;

        $pdfService = new PdfService();
        $pdfBinary = $pdfService->generateTicketClosurePdf($ticket, $activo);

        $fileCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', $ticket['codigo_ticket'] ?? 'TICKET');
        $inline = isset($_GET['inline']) && $_GET['inline'] === '1';
        $disposition = $inline ? 'inline' : 'attachment';

        header('Content-Type: application/pdf');
        header("Content-Disposition: {$disposition}; filename=\"Acta-Cierre-{$fileCode}.pdf\"");
        header('Content-Length: ' . strlen($pdfBinary));
        echo $pdfBinary;
        exit;
    }
}
