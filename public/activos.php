<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\ViewHelper;
use App\Middleware\RoleMiddleware;
use App\Models\ActivoModel;

$base = ViewHelper::getBasePath();
$user = ViewHelper::requireAuth([RoleMiddleware::ROL_ADMIN_TECNICO]);

ViewHelper::renderHead('Activos TI y Códigos QR', $base);
ViewHelper::renderShellStart('activos', 'Gestión de Activos Tecnológicos y Códigos QR', $user, $base);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Inventario de Equipos Tecnológicos</h2>
        <p class="text-muted small mb-0">Cada activo genera automáticamente un código QR único listo para imprimir y escanear.</p>
    </div>
    <button type="button" class="btn btn-espe" id="btnNuevoActivo">
        <i class="bi bi-plus-lg me-1"></i> Registrar Activo
    </button>
</div>

<!-- Filtros -->
<div class="card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label class="form-label small fw-semibold mb-1">Buscar equipo</label>
            <input type="text" id="filtroActivoSearch" class="form-control form-control-sm" placeholder="Código, nombre, marca, serie o ubicación...">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Categoría</label>
            <select id="filtroActivoCategoria" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach (ActivoModel::CATEGORIAS as $cat): ?>
                    <option value="<?= ViewHelper::escape($cat) ?>"><?= ViewHelper::escape($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Estado</label>
            <select id="filtroActivoEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach (ActivoModel::ESTADOS as $est): ?>
                    <option value="<?= ViewHelper::escape($est) ?>"><?= ViewHelper::escape($est) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button type="button" id="btnFiltrarActivos" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-search me-1"></i> Filtrar
            </button>
        </div>
    </div>
</div>

<!-- Tabla -->
<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Equipo</th>
                    <th>Categoría</th>
                    <th>Marca / Modelo</th>
                    <th>Serie</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="activosTableBody">
                <tr><td colspan="8" class="text-center text-muted py-4">Cargando activos...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar Activo -->
<div class="modal fade" id="modalActivoForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="activoForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalActivoTitle">Registrar Activo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="activoId">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Identificador Único *</label>
                        <input type="text" id="activoCodigo" class="form-control text-uppercase" placeholder="ACT-LAB01-015" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Nombre del Equipo *</label>
                        <input type="text" id="activoNombre" class="form-control" placeholder="Laptop Dell Latitude 5440" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Categoría *</label>
                        <select id="activoCategoria" class="form-select" required>
                            <?php foreach (ActivoModel::CATEGORIAS as $cat): ?>
                                <option value="<?= ViewHelper::escape($cat) ?>"><?= ViewHelper::escape($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Marca *</label>
                        <input type="text" id="activoMarca" class="form-control" placeholder="Dell / HP / Epson / Cisco" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Modelo *</label>
                        <input type="text" id="activoModelo" class="form-control" placeholder="Latitude 5440" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Número de Serie *</label>
                        <input type="text" id="activoSerie" class="form-control text-uppercase" placeholder="SN-2026-0001" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Ubicación *</label>
                        <input type="text" id="activoUbicacion" class="form-control" placeholder="Laboratorio de Redes A-204" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Estado *</label>
                        <select id="activoEstado" class="form-select" required>
                            <?php foreach (ActivoModel::ESTADOS as $est): ?>
                                <option value="<?= ViewHelper::escape($est) ?>"><?= ViewHelper::escape($est) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-espe" id="btnGuardarActivo">Guardar y Generar QR</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ver / Imprimir QR -->
<div class="modal fade" id="modalVerQr" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Etiqueta QR del Activo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="qrPrintableArea">
                <div class="border rounded-3 p-3 bg-white">
                    <div class="small fw-bold text-success mb-1">ESPEU • SOPORTE TI</div>
                    <img id="qrPreviewImg" src="" alt="Código QR" class="img-fluid my-2" style="max-width:210px;">
                    <div class="fw-bold fs-6" id="qrPreviewCodigo"></div>
                    <div class="small text-muted" id="qrPreviewNombre"></div>
                    <div class="small text-muted" id="qrPreviewUbicacion"></div>
                </div>
            </div>
            <div class="modal-footer justify-content-center no-print">
                <a id="btnDescargarQrPng" href="#" class="btn btn-espe btn-sm" download>
                    <i class="bi bi-download me-1"></i> Descargar PNG
                </a>
                <button type="button" id="btnImprimirQr" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer me-1"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

<?php ViewHelper::renderShellEnd($base, ['assets/js/activos.js']); ?>
