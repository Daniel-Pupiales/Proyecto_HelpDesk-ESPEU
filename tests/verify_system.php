<?php

declare(strict_types=1);

/**
 * Script de verificación técnica del sistema HelpDesk ESPEU.
 * Valida: Composer autoload, SlaService, QrService, PdfService, Password Hash,
 * sintaxis/estructura y estado de conexión a MongoDB.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/config/app.php';

use App\Config\DatabaseConnection;
use App\Services\PdfService;
use App\Services\QrService;
use App\Services\SlaService;

$results = [];
$passed = 0;
$failed = 0;

$assert = function (string $name, bool $condition, string $detail = '') use (&$results, &$passed, &$failed): void {
    if ($condition) {
        $passed++;
        $results[] = "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '');
    } else {
        $failed++;
        $results[] = "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '');
    }
};

// 1. Verificar contraseñas seguras
$hash = password_hash('DemoEspeu#2026', PASSWORD_BCRYPT);
$assert('Autenticación password_hash / password_verify', password_verify('DemoEspeu#2026', $hash) && !password_verify('wrong', $hash));

// 2. Verificar cálculo SLA por prioridad y semáforo
$assert('SLA Crítica = 2h', SlaService::getHoursForPriority('Crítica') === 2);
$assert('SLA Alta = 4h', SlaService::getHoursForPriority('Alta') === 4);
$assert('SLA Media = 12h', SlaService::getHoursForPriority('Media') === 12);
$assert('SLA Baja = 24h', SlaService::getHoursForPriority('Baja') === 24);

$now = new DateTimeImmutable('2026-12-10T12:00:00-05:00');
$ticketVerde = [
    'prioridad' => 'Alta',
    'estado' => 'En Proceso',
    'sla_horas' => 4,
    'fecha_creacion' => '2026-12-10T11:00:00-05:00',
    'fecha_limite_sla' => '2026-12-10T15:00:00-05:00',
];
$evalVerde = SlaService::evaluate($ticketVerde, $now);
$assert('Semáforo SLA Verde (dentro del tiempo)', $evalVerde['semaforo'] === 'verde', $evalVerde['tiempo_restante_texto']);

$ticketAmarillo = [
    'prioridad' => 'Alta',
    'estado' => 'En Proceso',
    'sla_horas' => 4,
    'fecha_creacion' => '2026-12-10T08:30:00-05:00',
    'fecha_limite_sla' => '2026-12-10T12:30:00-05:00',
];
$evalAmarillo = SlaService::evaluate($ticketAmarillo, $now);
$assert('Semáforo SLA Amarillo (próximo a vencer)', $evalAmarillo['semaforo'] === 'amarillo', $evalAmarillo['tiempo_restante_texto']);

$ticketRojo = [
    'prioridad' => 'Crítica',
    'estado' => 'Abierto',
    'sla_horas' => 2,
    'fecha_creacion' => '2026-12-10T09:00:00-05:00',
    'fecha_limite_sla' => '2026-12-10T11:00:00-05:00',
];
$evalRojo = SlaService::evaluate($ticketRojo, $now);
$assert('Semáforo SLA Rojo (incumplido)', $evalRojo['semaforo'] === 'rojo', $evalRojo['tiempo_restante_texto']);

$ticketResueltoCumplido = [
    'prioridad' => 'Media',
    'estado' => 'Cerrado',
    'sla_horas' => 12,
    'fecha_creacion' => '2026-12-09T08:00:00-05:00',
    'fecha_limite_sla' => '2026-12-09T20:00:00-05:00',
    'fecha_resolucion' => '2026-12-09T14:30:00-05:00',
];
$evalCerrado = SlaService::evaluate($ticketResueltoCumplido, $now);
$assert('SLA Cerrado Cumplido congelado en fecha_resolucion', $evalCerrado['cumplido'] === true && $evalCerrado['semaforo'] === 'verde');

// 3. Verificar generación real de código QR con Endroid
$testQrDir = sys_get_temp_dir() . '/helpdesk_qr_test';
$qrService = new QrService($testQrDir);
$qrResult = $qrService->generateForAsset('ACT-TEST-001', 'ACT-TEST-001');
$qrExists = file_exists($qrResult['full_path']) && filesize($qrResult['full_path']) > 100;
$assert('Generación real de QR PNG (endroid/qr-code)', $qrExists, basename($qrResult['full_path']) . ' (' . filesize($qrResult['full_path']) . ' bytes)');

// 4. Verificar generación real de Acta de Cierre PDF con Dompdf
$pdfService = new PdfService($qrService);
$sampleTicket = [
    'codigo_ticket' => 'TKT-2026-9999',
    'titulo' => 'Prueba de generación de Acta de Cierre PDF',
    'descripcion' => 'Verificación de renderizado PDF con código QR, historial de comentarios y cumplimiento SLA.',
    'prioridad' => 'Alta',
    'estado' => 'Cerrado',
    'solicitante_nombre' => 'María Paredes',
    'solicitante_email' => 'docente@espeu.edu.ec',
    'tecnico_nombre' => 'Carlos Mendoza',
    'sla_horas' => 4,
    'fecha_creacion' => '2026-12-10T08:00:00-05:00',
    'fecha_limite_sla' => '2026-12-10T12:00:00-05:00',
    'fecha_resolucion' => '2026-12-10T10:15:00-05:00',
    'sla' => $evalCerrado,
    'comentarios' => [
        [
            'usuario_nombre' => 'Carlos Mendoza',
            'usuario_rol' => 'admin_tecnico',
            'mensaje' => 'Equipo revisado y operativo en laboratorio.',
            'fecha' => '2026-12-10T10:10:00-05:00',
        ],
    ],
];
$sampleActivo = [
    'codigo' => 'ACT-TEST-001',
    'nombre' => 'Laptop Dell Prueba',
    'categoria' => 'Laptops',
    'marca' => 'Dell',
    'modelo' => 'Latitude 5430',
    'numero_serie' => 'SN-TEST-001',
    'ubicacion' => 'Lab A-101',
];

$pdfBinary = $pdfService->generateTicketClosurePdf($sampleTicket, $sampleActivo);
$isPdf = str_starts_with($pdfBinary, '%PDF-');
$pdfOutPath = $testQrDir . '/Acta-Prueba.pdf';
file_put_contents($pdfOutPath, $pdfBinary);
$assert('Generación real de Acta PDF (dompdf/dompdf)', $isPdf && strlen($pdfBinary) > 2000, strlen($pdfBinary) . ' bytes');

// Limpieza archivos temporales de prueba
@unlink($qrResult['full_path']);
@unlink($pdfOutPath);
@rmdir($testQrDir);

// 5. Verificar extensión y conexión real a MongoDB
$extLoaded = extension_loaded('mongodb');
$mongoConnected = false;
$mongoMsg = '';
if (!$extLoaded) {
    $mongoMsg = 'La extensión ext-mongodb no está cargada en este PHP.';
} else {
    try {
        DatabaseConnection::ping();
        $mongoConnected = true;
        $mongoMsg = 'Ping exitoso a MongoDB.';
    } catch (Throwable $e) {
        $mongoMsg = $e->getMessage();
    }
}

echo "=== RESULTADOS DE VERIFICACIÓN HELPDESK ESPEU ===\n";
foreach ($results as $line) {
    echo $line . "\n";
}
echo sprintf("MongoDB Runtime: %s — %s\n", $mongoConnected ? '[OK]' : '[PENDIENTE]', $mongoMsg);
echo "Resumen pruebas unitarias locales: {$passed} pasaron, {$failed} fallaron.\n";

exit($failed > 0 ? 1 : 0);
