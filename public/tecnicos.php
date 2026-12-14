<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\ViewHelper;
use App\Middleware\RoleMiddleware;

$base = ViewHelper::getBasePath();
$user = ViewHelper::requireAuth([RoleMiddleware::ROL_ADMIN_TECNICO]);

ViewHelper::renderHead('Técnicos y Usuarios', $base);
ViewHelper::renderShellStart('tecnicos', 'Administración de Técnicos y Usuarios', $user, $base);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Equipo de Soporte TI y Cuentas del Sistema</h2>
        <p class="text-muted small mb-0">Los técnicos registrados aquí se almacenan en MongoDB y alimentan las asignaciones y el dashboard.</p>
    </div>
    <button type="button" class="btn btn-espe" id="btnNuevoUsuario">
        <i class="bi bi-person-plus me-1"></i> Registrar Técnico / Usuario
    </button>
</div>

<div class="card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Filtrar por Rol</label>
            <select id="filtroUsuarioRol" class="form-select form-select-sm">
                <option value="">Todos los roles</option>
                <option value="admin_tecnico" selected>Administrador / Técnico</option>
                <option value="usuario_final">Usuario Final</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="button" id="btnFiltrarUsuarios" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-funnel me-1"></i> Aplicar
            </button>
        </div>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Departamento</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="usuariosTableBody">
                <tr><td colspan="7" class="text-center text-muted py-4">Cargando usuarios...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar Usuario -->
<div class="modal fade" id="modalUsuarioForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="usuarioForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalUsuarioTitle">Registrar Técnico / Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="usuarioId">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre Completo *</label>
                    <input type="text" id="usuarioNombre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Correo Institucional *</label>
                    <input type="email" id="usuarioEmail" class="form-control" required>
                </div>
                <div class="mb-3" id="grupoRol">
                    <label class="form-label fw-semibold">Rol *</label>
                    <select id="usuarioRol" class="form-select" required>
                        <option value="admin_tecnico">Administrador / Técnico</option>
                        <option value="usuario_final">Usuario Final</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Departamento</label>
                    <input type="text" id="usuarioDepartamento" class="form-control" placeholder="Soporte Técnico TI">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Especialidad (para técnicos)</label>
                    <input type="text" id="usuarioEspecialidad" class="form-control" placeholder="Redes, Hardware, Impresoras...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="text" id="usuarioTelefono" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold" id="labelPassword">Contraseña * (mín. 6 caracteres)</label>
                    <input type="password" id="usuarioPassword" class="form-control" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-espe">Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php ViewHelper::renderShellEnd($base, ['assets/js/tecnicos.js']); ?>
