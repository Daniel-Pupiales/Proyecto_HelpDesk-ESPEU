<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\ViewHelper;
use App\Middleware\RoleMiddleware;

$base = ViewHelper::getBasePath();
$user = ViewHelper::requireAuth();
$isAdmin = ($user['rol'] ?? '') === RoleMiddleware::ROL_ADMIN_TECNICO;

ViewHelper::renderHead('Escáner QR de Activos', $base);
ViewHelper::renderShellStart('escaner', 'Lectura de Códigos QR con Cámara (html5-qrcode)', $user, $base);
?>

<div id="scannerRoot" data-role="<?= ViewHelper::escape((string) $user['rol']) ?>">
    <div class="row g-4">
        <!-- Columna del Lector de Cámara Real -->
        <div class="col-12 col-lg-5">
            <div class="card p-3">
                <h2 class="h6 fw-bold mb-2">
                    <i class="bi bi-camera-video me-1 text-success"></i> Escáner Óptico por Cámara
                </h2>
                <p class="small text-muted mb-3">
                    Apunte la cámara de su teléfono o computadora hacia la etiqueta QR del equipo tecnológico. El sistema consultará automáticamente su ficha e historial en MongoDB.
                </p>

                <div id="httpsWarningBox" class="alert alert-warning small d-none">
                    <strong><i class="bi bi-shield-exclamation me-1"></i> Contexto no seguro detectado:</strong>
                    Los navegadores móviles bloquean la cámara en direcciones HTTP de red local (excepto <code>localhost</code>). Use HTTPS (ej. ngrok o certificado SSL local) para activar la cámara desde el celular.
                </div>

                <div class="mb-3">
                    <label for="cameraSelect" class="form-label small fw-semibold mb-1">Cámara disponible</label>
                    <select id="cameraSelect" class="form-select form-select-sm"></select>
                </div>

                <div id="qrReader" class="mb-3"></div>

                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" id="btnStartScan" class="btn btn-espe btn-sm">
                        <i class="bi bi-play-fill me-1"></i> Iniciar Cámara
                    </button>
                    <button type="button" id="btnStopScan" class="btn btn-outline-danger btn-sm" disabled>
                        <i class="bi bi-stop-fill me-1"></i> Detener
                    </button>
                </div>

                <div id="scanStatusMsg" class="small text-center text-muted mt-3">
                    Presione "Iniciar Cámara" para leer un código QR físico.
                </div>
            </div>
        </div>

        <!-- Columna de Resultado del Equipo + Historial + Creación de Ticket Precargado -->
        <div class="col-12 col-lg-7">
            <div id="scannedPlaceholder" class="card p-5 text-center text-muted">
                <i class="bi bi-qr-code-scan display-4 mb-3 text-success"></i>
                <h3 class="h6 fw-bold text-dark">Esperando lectura de código QR</h3>
                <p class="small mb-0">
                    Al escanear una etiqueta QR válida, aquí aparecerán los datos del equipo, su historial de incidencias y el formulario de ticket precargado.
                </p>
            </div>

            <div id="scannedAssetContainer" class="d-none">
                <!-- Ficha del Activo -->
                <div class="card p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="badge bg-success mb-1" id="scanActivoCodigo"></span>
                            <h3 class="h5 fw-bold mb-0" id="scanActivoNombre"></h3>
                        </div>
                        <span class="badge text-bg-light border fs-6" id="scanActivoEstado"></span>
                    </div>
                    <div class="row g-2 small text-muted mt-1">
                        <div class="col-sm-6"><strong>Categoría:</strong> <span id="scanActivoCategoria"></span></div>
                        <div class="col-sm-6"><strong>Marca / Modelo:</strong> <span id="scanActivoMarcaModelo"></span></div>
                        <div class="col-sm-6"><strong>Serie:</strong> <span id="scanActivoSerie"></span></div>
                        <div class="col-sm-6"><strong>Ubicación:</strong> <span id="scanActivoUbicacion"></span></div>
                    </div>
                </div>

                <!-- Crear Ticket Precargado -->
                <div class="card p-3 mb-3 border-success-subtle">
                    <h4 class="h6 fw-bold text-success mb-3">
                        <i class="bi bi-plus-circle me-1"></i> Crear Ticket para este Equipo (Datos Precargados)
                    </h4>
                    <form id="qrTicketForm">
                        <input type="hidden" id="qrTicketActivoId">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Código Activo (QR)</label>
                                <input type="text" id="qrTicketActivoCodigo" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Prioridad (SLA) *</label>
                                <select id="qrTicketPrioridad" class="form-select form-select-sm" required>
                                    <option value="Crítica">Crítica (2 horas)</option>
                                    <option value="Alta">Alta (4 horas)</option>
                                    <option value="Media" selected>Media (12 horas)</option>
                                    <option value="Baja">Baja (24 horas)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Título de la Incidencia *</label>
                                <input type="text" id="qrTicketTitulo" class="form-control form-control-sm" placeholder="Describa brevemente la falla detectada" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Descripción *</label>
                                <textarea id="qrTicketDescripcion" class="form-control form-control-sm" rows="2" placeholder="Detalle lo observado en el equipo..." required></textarea>
                            </div>
                            <div class="col-12 text-end mt-2">
                                <button type="submit" class="btn btn-espe btn-sm">
                                    <i class="bi bi-send me-1"></i> Registrar Ticket con Activo
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Historial de Incidencias del Activo -->
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h4 class="h6 fw-bold mb-0"><i class="bi bi-clock-history me-1"></i> Historial de Incidencias del Equipo</h4>
                        <span class="badge bg-secondary" id="scanTotalIncidencias">0</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ticket</th>
                                    <th>Incidencia</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <?php if ($isAdmin): ?>
                                    <th class="text-end">Acción Rápida</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="scanHistorialBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
ViewHelper::renderShellEnd($base, [
    'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js',
    'assets/js/escaner.js',
]);
?>
