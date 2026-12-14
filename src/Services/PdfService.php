<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    private QrService $qrService;

    public function __construct(?QrService $qrService = null)
    {
        $this->qrService = $qrService ?? new QrService();
    }

    public function generateTicketClosurePdf(array $ticket, ?array $activo = null): string
    {
        $codigoActivo = $activo['codigo'] ?? ($ticket['activo_codigo'] ?? 'SIN-CODIGO');
        $qrDataUri = $this->qrService->getDataUri($codigoActivo);

        $html = $this->renderHtml($ticket, $activo, $qrDataUri);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function renderHtml(array $ticket, ?array $activo, string $qrDataUri): string
    {
        $esc = static fn(mixed $val): string => htmlspecialchars((string) ($val ?? '—'), ENT_QUOTES, 'UTF-8');

        $sla = $ticket['sla'] ?? SlaService::evaluate($ticket);
        $slaBadgeColor = match ($sla['semaforo'] ?? 'verde') {
            'rojo' => '#dc2626',
            'amarillo' => '#d97706',
            default => '#15803d',
        };

        $fechaCreacion = $this->formatIsoDate($ticket['fecha_creacion'] ?? null);
        $fechaLimite = $this->formatIsoDate($ticket['fecha_limite_sla'] ?? null);
        $fechaResolucion = $this->formatIsoDate($ticket['fecha_resolucion'] ?? null);
        $fechaEmision = date('d/m/Y H:i');

        $comentariosHtml = '';
        $comentarios = $ticket['comentarios'] ?? [];
        if (empty($comentarios)) {
            $comentariosHtml = '<tr><td colspan="3" style="text-align:center;color:#64748b;">Sin comentarios registrados.</td></tr>';
        } else {
            foreach ($comentarios as $c) {
                $fCom = $this->formatIsoDate($c['fecha'] ?? null);
                $rolLabel = ($c['usuario_rol'] ?? '') === 'admin_tecnico' ? 'Técnico' : 'Usuario';
                $comentariosHtml .= sprintf(
                    '<tr>
                        <td style="width:20%%;">%s</td>
                        <td style="width:25%%;"><strong>%s</strong><br><span style="font-size:9px;color:#64748b;">%s</span></td>
                        <td style="width:55%%;">%s</td>
                    </tr>',
                    $esc($fCom),
                    $esc($c['usuario_nombre'] ?? 'Sistema'),
                    $esc($rolLabel),
                    nl2br($esc($c['mensaje'] ?? ''))
                );
            }
        }

        $codigoActivo = $activo['codigo'] ?? ($ticket['activo_codigo'] ?? 'SIN-CODIGO');
        $activoNombre = $activo['nombre'] ?? ($ticket['activo_nombre'] ?? 'No especificado');
        $activoCategoria = $activo['categoria'] ?? 'No especificada';
        $activoMarcaModelo = trim(($activo['marca'] ?? '') . ' ' . ($activo['modelo'] ?? '')) ?: 'No especificado';
        $activoSerie = $activo['numero_serie'] ?? 'No especificado';
        $activoUbicacion = $activo['ubicacion'] ?? 'No especificada';

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 22px 26px; }
    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 11px;
        color: #1e293b;
        line-height: 1.45;
    }
    .header {
        border-bottom: 3px solid #0f4c3a;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .brand-title {
        font-size: 17px;
        font-weight: bold;
        color: #0f4c3a;
        margin: 0;
    }
    .brand-sub {
        font-size: 10px;
        color: #475569;
        margin: 2px 0 0 0;
    }
    .doc-badge {
        text-align: right;
        vertical-align: middle;
    }
    .ticket-code {
        display: inline-block;
        background: #0f4c3a;
        color: #ffffff;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: bold;
        border-radius: 4px;
    }
    .section-title {
        background: #f1f5f9;
        color: #0f4c3a;
        font-weight: bold;
        font-size: 11px;
        padding: 5px 8px;
        border-left: 4px solid #0f4c3a;
        margin: 12px 0 6px 0;
        text-transform: uppercase;
    }
    table.info-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.info-grid td, table.info-grid th {
        border: 1px solid #cbd5e1;
        padding: 6px 8px;
        vertical-align: top;
    }
    table.info-grid th {
        background: #f8fafc;
        text-align: left;
        width: 22%;
        color: #334155;
    }
    .sla-pill {
        display: inline-block;
        padding: 3px 8px;
        color: #ffffff;
        background-color: {$slaBadgeColor};
        border-radius: 3px;
        font-weight: bold;
        font-size: 10px;
    }
    .qr-box {
        text-align: center;
        border: 1px solid #cbd5e1;
        padding: 8px;
        background: #ffffff;
    }
    .signatures {
        width: 100%;
        border-collapse: collapse;
        margin-top: 28px;
    }
    .signatures td {
        width: 50%;
        text-align: center;
        padding: 12px 18px 0 18px;
        vertical-align: bottom;
    }
    .sig-line {
        border-top: 1px solid #334155;
        margin-top: 42px;
        padding-top: 5px;
        font-size: 10px;
    }
    .footer-note {
        margin-top: 16px;
        font-size: 9px;
        color: #64748b;
        text-align: center;
        border-top: 1px solid #e2e8f0;
        padding-top: 6px;
    }
</style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand-title">ESPEU — DEPARTAMENTO DE SOPORTE TÉCNICO TI</p>
                    <p class="brand-sub">Acta Oficial de Atención y Cierre de Ticket de Soporte</p>
                </td>
                <td class="doc-badge">
                    <span class="ticket-code">{$esc($ticket['codigo_ticket'] ?? '')}</span><br>
                    <span style="font-size:9px;color:#64748b;">Emitido: {$esc($fechaEmision)}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">1. Información General del Ticket y SLA</div>
    <table class="info-grid">
        <tr>
            <th>Título</th>
            <td colspan="3"><strong>{$esc($ticket['titulo'] ?? '')}</strong></td>
        </tr>
        <tr>
            <th>Estado Actual</th>
            <td>{$esc($ticket['estado'] ?? '')}</td>
            <th>Prioridad / SLA</th>
            <td>{$esc($ticket['prioridad'] ?? '')} ({$esc($sla['sla_horas'] ?? '')} horas)</td>
        </tr>
        <tr>
            <th>Solicitante</th>
            <td>{$esc($ticket['solicitante_nombre'] ?? '')}<br><span style="font-size:9px;color:#64748b;">{$esc($ticket['solicitante_email'] ?? '')}</span></td>
            <th>Técnico Responsable</th>
            <td>{$esc($ticket['tecnico_nombre'] ?? 'Sin asignar')}</td>
        </tr>
        <tr>
            <th>Fecha de Registro</th>
            <td>{$esc($fechaCreacion)}</td>
            <th>Límite SLA</th>
            <td>{$esc($fechaLimite)}</td>
        </tr>
        <tr>
            <th>Fecha de Resolución</th>
            <td>{$esc($fechaResolucion)}</td>
            <th>Tiempo de Atención</th>
            <td>{$esc($sla['tiempo_transcurrido_texto'] ?? '—')}</td>
        </tr>
        <tr>
            <th>Cumplimiento SLA</th>
            <td colspan="3">
                <span class="sla-pill">{$esc($sla['estado_sla'] ?? '')}</span>
                &nbsp; {$esc($sla['tiempo_restante_texto'] ?? '')}
            </td>
        </tr>
        <tr>
            <th>Descripción de la Incidencia</th>
            <td colspan="3">{$esc($ticket['descripcion'] ?? '')}</td>
        </tr>
    </table>

    <div class="section-title">2. Datos del Activo Tecnológico y Código QR</div>
    <table class="info-grid">
        <tr>
            <td style="width:72%; padding:0; border:none;">
                <table class="info-grid" style="margin:0;">
                    <tr>
                        <th style="width:30%;">Código de Activo</th>
                        <td><strong>{$esc($codigoActivo)}</strong></td>
                    </tr>
                    <tr>
                        <th>Nombre del Equipo</th>
                        <td>{$esc($activoNombre)}</td>
                    </tr>
                    <tr>
                        <th>Categoría</th>
                        <td>{$esc($activoCategoria)}</td>
                    </tr>
                    <tr>
                        <th>Marca / Modelo</th>
                        <td>{$esc($activoMarcaModelo)}</td>
                    </tr>
                    <tr>
                        <th>Número de Serie</th>
                        <td>{$esc($activoSerie)}</td>
                    </tr>
                    <tr>
                        <th>Ubicación Física</th>
                        <td>{$esc($activoUbicacion)}</td>
                    </tr>
                </table>
            </td>
            <td class="qr-box" style="width:28%;">
                <img src="{$qrDataUri}" alt="QR Activo" style="width:118px;height:118px;"><br>
                <strong style="font-size:10px;">{$esc($codigoActivo)}</strong>
            </td>
        </tr>
    </table>

    <div class="section-title">3. Historial de Comentarios y Seguimiento</div>
    <table class="info-grid">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Autor</th>
                <th>Detalle / Comentario</th>
            </tr>
        </thead>
        <tbody>
            {$comentariosHtml}
        </tbody>
    </table>

    <div class="section-title">4. Conformidad y Firmas</div>
    <p style="font-size:10px;color:#475569;margin:4px 0 0 0;">
        Las partes suscriben la presente acta certificando que la incidencia reportada sobre el activo indicado ha sido atendida conforme al registro técnico del sistema HelpDesk ESPEU.
    </p>
    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line">
                    <strong>{$esc($ticket['tecnico_nombre'] ?? 'Técnico de Soporte TI')}</strong><br>
                    Departamento de Soporte Técnico ESPEU
                </div>
            </td>
            <td>
                <div class="sig-line">
                    <strong>{$esc($ticket['solicitante_nombre'] ?? 'Usuario Solicitante')}</strong><br>
                    Firma de Conformidad del Usuario
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Documento generado automáticamente por HelpDesk ESPEU (PHP 8 + MongoDB + Dompdf + Endroid QR).
    </div>
</body>
</html>
HTML;
    }

    private function formatIsoDate(?string $iso): string
    {
        if (empty($iso)) {
            return 'Pendiente';
        }
        $ts = strtotime($iso);
        if ($ts === false) {
            return $iso;
        }
        return date('d/m/Y H:i', $ts);
    }
}
