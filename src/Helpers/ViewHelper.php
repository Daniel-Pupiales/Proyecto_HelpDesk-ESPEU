<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Middleware\RoleMiddleware;

class ViewHelper
{
    public static function getBasePath(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($scriptDir, '/');
        return $base === '' ? '' : $base;
    }

    public static function requireAuth(?array $allowedRoles = null): array
    {
        $base = self::getBasePath();
        $user = Session::getUser();

        if ($user === null) {
            header("Location: {$base}/login.php");
            exit;
        }

        if ($allowedRoles !== null && !in_array($user['rol'] ?? '', $allowedRoles, true)) {
            $fallback = ($user['rol'] ?? '') === RoleMiddleware::ROL_USUARIO_FINAL
                ? "{$base}/tickets.php?acceso=denegado"
                : "{$base}/dashboard.php";
            header("Location: {$fallback}");
            exit;
        }

        return $user;
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    public static function renderHead(string $title, string $basePath): void
    {
        $t = self::escape($title);
        $b = self::escape($basePath);
        echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-base" content="{$b}">
    <title>{$t} | HelpDesk ESPEU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{$b}/assets/css/app.css" rel="stylesheet">
</head>
HTML;
    }

    public static function renderShellStart(string $activePage, string $pageTitle, array $user, string $basePath): void
    {
        $isAdmin = ($user['rol'] ?? '') === RoleMiddleware::ROL_ADMIN_TECNICO;
        $rolLabel = $isAdmin ? 'Administrador / Técnico' : 'Usuario Final';
        $nombre = self::escape((string) ($user['nombre'] ?? 'Usuario'));
        $email = self::escape((string) ($user['email'] ?? ''));
        $titleEsc = self::escape($pageTitle);
        $b = self::escape($basePath);
        $dashLabel = $isAdmin ? 'Dashboard Analítico' : 'Mi Resumen';

        $active = static fn(string $key): string => $activePage === $key ? 'active' : '';

        $adminLinks = '';
        if ($isAdmin) {
            $adminLinks = <<<HTML
            <a href="{$b}/activos.php" class="nav-link-item {$active('activos')}">
                <i class="bi bi-pc-display"></i>
                <span>Activos TI y QR</span>
            </a>
            <a href="{$b}/tecnicos.php" class="nav-link-item {$active('tecnicos')}">
                <i class="bi bi-people"></i>
                <span>Técnicos y Usuarios</span>
            </a>
HTML;
        }

        echo <<<HTML
<body class="app-body">
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-wrapper">
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="bi bi-headset"></i></div>
            <div>
                <div class="brand-name">HelpDesk ESPEU</div>
                <div class="brand-sub">Soporte Técnico TI</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Operación</div>
            <a href="{$b}/dashboard.php" class="nav-link-item {$active('dashboard')}">
                <i class="bi bi-speedometer2"></i>
                <span>{$dashLabel}</span>
            </a>
            <a href="{$b}/tickets.php" class="nav-link-item {$active('tickets')}">
                <i class="bi bi-ticket-detailed"></i>
                <span>Gestión de Tickets</span>
            </a>
            <a href="{$b}/escaner.php" class="nav-link-item {$active('escaner')}">
                <i class="bi bi-qr-code-scan"></i>
                <span>Escáner QR</span>
            </a>
            {$adminLinks}
        </nav>
        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-avatar"><i class="bi bi-person-badge"></i></div>
                <div class="user-meta">
                    <div class="user-name">{$nombre}</div>
                    <div class="user-role">{$rolLabel}</div>
                </div>
            </div>
            <button type="button" id="btnLogout" class="btn btn-outline-light btn-sm w-100 mt-2">
                <i class="bi bi-box-arrow-right me-1"></i> Cerrar Sesión
            </button>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-light btn-sm d-lg-none" id="btnToggleSidebar" aria-label="Menú">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="topbar-title mb-0">{$titleEsc}</h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-check"></i> {$rolLabel}
                </span>
                <span class="text-muted small d-none d-md-inline">{$email}</span>
            </div>
        </header>
        <main class="app-content">
            <div id="globalAlertContainer"></div>
HTML;
    }

    public static function renderShellEnd(string $basePath, array $scripts = []): void
    {
        $b = self::escape($basePath);
        $scriptTags = '';
        foreach ($scripts as $src) {
            if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
                $s = self::escape($src);
            } else {
                $s = $b . '/' . ltrim(self::escape($src), '/');
            }
            $scriptTags .= "<script src=\"{$s}\"></script>\n";
        }

        echo <<<HTML
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{$b}/assets/js/api.js"></script>
<script src="{$b}/assets/js/layout.js"></script>
{$scriptTags}
</body>
</html>
HTML;
    }
}
