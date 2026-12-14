<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\ViewHelper;
use App\Middleware\RoleMiddleware;
use App\Models\TicketModel;

$base = ViewHelper::getBasePath();
$user = ViewHelper::requireAuth();
$isAdmin = ($user['rol'] ?? '') === RoleMiddleware::ROL_ADMIN_TECNICO;

ViewHelper::renderHead('Gestión de Tickets y SLA', $base);
ViewHelper::renderShellStart('tickets', 'Gestión de Tickets de Soporte y Control SLA', $user, $base);
?>

<div id="ticketsRoot" data-role="<?= ViewHelper::escape((string) $user['rol']) ?>" data-user-id="<?= ViewHelper::escape((string) $user['id']) ?>">
    <?php if (isset($_GET['acceso']) && $_GET['acceso'] === 'denegado'): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            No tiene permisos para acceder al módulo administrativo solicitado.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1"><?= $isAdmin ? 'Bandeja General de Tickets' : 'Mis Tickets de Soporte' ?></h2>
            <p class="text-muted small mb-0">
                SLA automático: Crítica (2h) • Alta (4h) • Media (12h) • Baja (24h).
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= ViewHelper::escape($base) ?>/escaner.php" class="btn btn-outline-success">
                <i class="bi bi-qr-code-scan me-1"></i> Escanear QR
            </a>
            <button type="button" class="btn btn-espe" id="btnNuevoTicket">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Ticket
            </button>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold mb-1">Buscar</label>
                <input type="text" id="filtroTicketSearch" class="form-control form-control-sm" placeholder="Código, título, equipo o solicitante...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Estado</label>
                <select id="filtroTicketEstado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach (TicketModel::ESTADOS as $est): ?>
                        <option value="<?= ViewHelper::escape($est) ?>"><?= ViewHelper::escape($est) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Prioridad</label>
                <select id="filtroTicketPrioridad" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <?php foreach (TicketModel::PRIORIDADES as $pri): ?>
                        <option value="<?= ViewHelper::escape($pri) ?>"><?= ViewHelper::escape($pri) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($isAdmin): ?>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Técnico</label>
                <select id="filtroTicketTecnico" class="form-select form-select-sm">
                    <option value="">Todos</option>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-12 col-md-2 d-grid">
                <button type="button" id="btnFiltrarTickets" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
            </div>
        </div>
    </div>

    <!-- Tabla de Tickets -->
    <div class="card p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ticket</th>
                        <th>Activo TI</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Técnico Asignado</th>
                        <th>Semáforo SLA</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody id="ticketsTableBody">
                    <tr><td colspan="7" class="text-center text-muted py-4">Cargando tickets...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear Ticket -->
<div class="modal fade" id="modalNuevoTicket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="nuevoTicketForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Registrar Nueva Incidencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Activo Tecnológico *</label>
                        <select id="ticketActivoId" class="form-select" required>
                            <option value="">Seleccione un equipo...</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Prioridad (SLA) *</label>
                        <select id="ticketPrioridad" class="form-select" required>
                            <option value="Crítica">Crítica (2 horas)</option>
                            <option value="Alta">Alta (4 horas)</option>
                            <option value="Media" selected>Media (12 horas)</option>
                            <option value="Baja">Baja (24 horas)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Título de la Incidencia *</label>
                        <input type="text" id="ticketTitulo" class="form-control" placeholder="Ej: Equipo no enciende / Sin conexión de red" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Descripción Detallada *</label>
                        <textarea id="ticketDescripcion" class="form-control" rows="3" placeholder="Describa los síntomas, mensajes de error o ubicación exacta..." required></textarea>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Asignar Técnico (opcional)</label>
                        <select id="ticketTecnicoInicial" class="form-select">
                            <option value="">Sin asignar</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-espe">Registrar Ticket</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detalle Ticket (SLA, Asignación, Estados, Comentarios, Historial, PDF) -->
<div class="modal fade" id="modalDetalleTicket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="detCodigoTitulo">Detalle del Ticket</h5>
                    <small class="text-muted" id="detSubtitulo"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="card p-3 mb-3 bg-light border-0">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div id="detBadges"></div>
                                <div id="detSlaBox"></div>
                            </div>
                            <h6 class="fw-bold mt-2">Descripción</h6>
                            <p id="detDescripcion" class="mb-2"></p>
                            <div class="row small text-muted g-2">
                                <div class="col-sm-6"><strong>Activo:</strong> <span id="detActivo"></span></div>
                                <div class="col-sm-6"><strong>Solicitante:</strong> <span id="detSolicitante"></span></div>
                                <div class="col-sm-6"><strong>Registro:</strong> <span id="detFechaCreacion"></span></div>
                                <div class="col-sm-6"><strong>Límite SLA:</strong> <span id="detFechaLimite"></span></div>
                                <div class="col-sm-6"><strong>Resolución:</strong> <span id="detFechaResolucion"></span></div>
                                <div class="col-sm-6"><strong>Técnico:</strong> <span id="detTecnicoNombre"></span></div>
                            </div>
                        </div>

                        <?php if ($isAdmin): ?>
                        <div class="card p-3 mb-3">
                            <h6 class="fw-bold mb-3"><i class="bi bi-sliders me-1"></i> Gestión Técnica</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Asignar Técnico Responsable</label>
                                    <div class="input-group input-group-sm">
                                        <select id="detSelectTecnico" class="form-select"></select>
                                        <button type="button" id="btnAsignarTecnico" class="btn btn-outline-primary">Asignar</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Cambiar Estado</label>
                                    <div class="input-group input-group-sm">
                                        <select id="detSelectEstado" class="form-select">
                                            <?php foreach (TicketModel::ESTADOS as $est): ?>
                                                <option value="<?= ViewHelper::escape($est) ?>"><?= ViewHelper::escape($est) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" id="btnCambiarEstado" class="btn btn-espe">Actualizar</button>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <input type="text" id="detObservacionEstado" class="form-control form-control-sm" placeholder="Observación opcional para el historial de cambio de estado...">
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Comentarios anidados -->
                        <div class="card p-3">
                            <h6 class="fw-bold mb-3"><i class="bi bi-chat-left-text me-1"></i> Comentarios y Respuestas</h6>
                            <div id="detComentariosList" class="mb-3" style="max-height:260px;overflow-y:auto;"></div>
                            <form id="formAgregarComentario" class="d-flex gap-2">
                                <input type="text" id="inputNuevoComentario" class="form-control form-control-sm" placeholder="Escriba una actualización o respuesta..." required>
                                <button type="submit" class="btn btn-espe btn-sm text-nowrap">Enviar</button>
                            </form>
                        </div>
                    </div>

                    <!-- Historial de Estados -->
                    <div class="col-lg-5">
                        <div class="card p-3 h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1"></i> Trazabilidad de Estados (MongoDB)</h6>
                            <div id="detHistorialEstados" class="timeline-list"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <a id="btnDescargarPdf" href="#" target="_blank" class="btn btn-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Descargar Acta de Cierre PDF
                </a>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<?php ViewHelper::renderShellEnd($base, ['assets/js/tickets.js']); ?>
