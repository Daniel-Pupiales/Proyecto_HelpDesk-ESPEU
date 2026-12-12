<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;
use App\Helpers\Session;

class AuthMiddleware
{
    public static function handle(): array
    {
        $user = Session::getUser();
        if ($user === null) {
            Response::error('No autenticado. Debe iniciar sesión para acceder a este recurso.', 401);
        }
        return $user;
    }
}
