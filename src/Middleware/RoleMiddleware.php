<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;

class RoleMiddleware
{
    public const ROL_ADMIN_TECNICO = 'admin_tecnico';
    public const ROL_USUARIO_FINAL = 'usuario_final';

    public const ROLES_VALIDOS = [
        self::ROL_ADMIN_TECNICO,
        self::ROL_USUARIO_FINAL,
    ];

    public static function requireRole(array $user, array $allowedRoles): void
    {
        $userRole = $user['rol'] ?? '';
        if (!in_array($userRole, $allowedRoles, true)) {
            Response::error('Acceso denegado. No cuenta con permisos para esta operación.', 403);
        }
    }

    public static function requireAdminTecnico(array $user): void
    {
        self::requireRole($user, [self::ROL_ADMIN_TECNICO]);
    }
}
