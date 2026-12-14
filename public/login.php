<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Helpers\Session;
use App\Helpers\ViewHelper;

$base = ViewHelper::getBasePath();
if (Session::isAuthenticated()) {
    header("Location: {$base}/dashboard.php");
    exit;
}

ViewHelper::renderHead('Iniciar Sesión', $base);
?>
<body class="login-page">
    <div class="card login-card p-4 p-md-5 bg-white">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mb-3" style="width:64px;height:64px;font-size:1.8rem;">
                <i class="bi bi-headset"></i>
            </div>
            <h1 class="h4 fw-bold text-dark mb-1">HelpDesk ESPEU</h1>
            <p class="text-muted small mb-0">Mesa de Ayuda TI • Control SLA e Identificación QR</p>
        </div>

        <div id="loginAlert"></div>

        <form id="loginForm" novalidate>
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Correo institucional</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" placeholder="usuario@espeu.edu.ec" required autocomplete="username">
                </div>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>
            <button type="submit" id="btnSubmitLogin" class="btn btn-espe w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al Sistema
            </button>
        </form>

        <hr class="my-4">
        <div class="small text-muted">
            <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i> Roles del sistema</div>
            <ul class="mb-0 ps-3">
                <li><strong>Administrador / Técnico:</strong> Activos, QR, técnicos, tickets, SLA y dashboard.</li>
                <li><strong>Usuario Final:</strong> Reporte de incidencias, escaneo QR y seguimiento de sus tickets.</li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= ViewHelper::escape($base) ?>/assets/js/api.js"></script>
    <script src="<?= ViewHelper::escape($base) ?>/assets/js/login.js"></script>
</body>
</html>
