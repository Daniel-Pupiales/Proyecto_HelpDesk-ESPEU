<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\ViewHelper;
use App\Middleware\RoleMiddleware;

$base = ViewHelper::getBasePath();
$user = ViewHelper::requireAuth();
$isAdmin = ($user['rol'] ?? '') === RoleMiddleware::ROL_ADMIN_TECNICO;

ViewHelper::renderHead($isAdmin ? 'Dashboard Analítico' : 'Mi Resumen', $base);
ViewHelper::renderShellStart('dashboard', $isAdmin ? 'Dashboard Gerencial y Métricas SLA' : 'Panel de Usuario Final', $user, $base);
?>

<div id="dashboardRoot" data-role="<?= ViewHelper::escape((string) $user['rol']) ?>">
<?php if ($isAdmin): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Indicadores en Tiempo Real (MongoDB Aggregation)</h2>
            <p class="text-muted small mb-0">Métricas consolidadas de tickets, carga por técnico y cumplimiento de acuerdos SLA.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <label for="selectPeriodoSla" class="small fw-semibold text-muted mb-0">Agrupación SLA:</label>
            <select id="selectPeriodoSla" class="form-select form-select-sm" style="width:auto;">
                <option value="semana" selected>Por Semana</option>
                <option value="mes">Por Mes</option>
            </select>
            <button type="button" id="btnRefreshDashboard" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
        </div>
    </div>

    <!-- 5 Indicadores Generales -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Tickets</div>
                        <div class="kpi-value mt-1" id="kpiTotal">0</div>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-ticket-perforated"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi-card p-3 h-100" style="border-left-color:#0d6efd;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Abiertos</div>
                        <div class="kpi-value mt-1 text-primary" id="kpiAbiertos">0</div>
                    </div>
                    <div class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-folder2-open"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi-card p-3 h-100" style="border-left-color:#f59e0b;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">En Proceso</div>
                        <div class="kpi-value mt-1 text-warning-emphasis" id="kpiEnProceso">0</div>
                    </div>
                    <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-tools"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="card kpi-card p-3 h-100" style="border-left-color:#16a34a;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Resueltos / Cerrados</div>
                        <div class="kpi-value mt-1 text-success" id="kpiResueltos">0</div>
                    </div>
                    <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="card kpi-card p-3 h-100" style="border-left-color:#dc2626;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">SLA Incumplido</div>
                        <div class="kpi-value mt-1 text-danger" id="kpiSlaIncumplido">0</div>
                    </div>
                    <div class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3 Gráficos Chart.js -->
    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card p-3 h-100">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-pie-chart me-1 text-success"></i> Distribución de Tickets por Estado</h3>
                <div style="position:relative; height:290px;">
                    <canvas id="chartEstados"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card p-3 h-100">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-bar-chart me-1 text-success"></i> Carga de Tickets Atendidos por Técnico</h3>
                <div style="position:relative; height:290px;">
                    <canvas id="chartTecnicos"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card p-3">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-graph-up me-1 text-success"></i> Cumplimiento vs. Incumplimiento del SLA</h3>
                <div style="position:relative; height:310px;">
                    <canvas id="chartSla"></canvas>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Bienvenido, <?= ViewHelper::escape((string) $user['nombre']) ?></h2>
            <p class="text-muted small mb-0">Consulte el estado de sus solicitudes de soporte o escanee el QR de un equipo para reportar una falla.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= ViewHelper::escape($base) ?>/escaner.php" class="btn btn-espe btn-sm">
                <i class="bi bi-qr-code-scan me-1"></i> Escanear Equipo QR
            </a>
            <a href="<?= ViewHelper::escape($base) ?>/tickets.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-ticket-detailed me-1"></i> Mis Tickets
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3">
                <div class="kpi-label">Mis Tickets</div>
                <div class="kpi-value mt-1" id="uKpiTotal">0</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3" style="border-left-color:#0d6efd;">
                <div class="kpi-label">Abiertos</div>
                <div class="kpi-value mt-1 text-primary" id="uKpiAbiertos">0</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3" style="border-left-color:#f59e0b;">
                <div class="kpi-label">En Proceso</div>
                <div class="kpi-value mt-1 text-warning-emphasis" id="uKpiProceso">0</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3" style="border-left-color:#16a34a;">
                <div class="kpi-label">Resueltos</div>
                <div class="kpi-value mt-1 text-success" id="uKpiResueltos">0</div>
            </div>
        </div>
    </div>

    <div class="card p-3">
        <h3 class="h6 fw-bold mb-3">Últimas Solicitudes Registradas</h3>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Incidencia</th>
                        <th>Equipo</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>SLA</th>
                    </tr>
                </thead>
                <tbody id="userRecentTicketsBody">
                    <tr><td colspan="6" class="text-center text-muted py-4">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
</div>

<?php
ViewHelper::renderShellEnd($base, [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
    'assets/js/dashboard.js',
]);
?>
