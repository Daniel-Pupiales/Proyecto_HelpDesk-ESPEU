<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Session;
use App\Models\UsuarioModel;

class AuthService
{
    private UsuarioModel $usuarioModel;

    public function __construct(?UsuarioModel $usuarioModel = null)
    {
        $this->usuarioModel = $usuarioModel ?? new UsuarioModel();
    }

    public function attemptLogin(string $email, string $password): array
    {
        $user = $this->usuarioModel->findByEmail($email);

        if ($user === null || !password_verify($password, (string) ($user['password_hash'] ?? ''))) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Credenciales inválidas. Verifique su correo y contraseña.',
            ];
        }

        if (empty($user['activo'])) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'Su cuenta se encuentra desactivada. Contacte al administrador.',
            ];
        }

        unset($user['password_hash']);
        Session::setUser($user);

        return [
            'ok' => true,
            'status' => 200,
            'user' => Session::getUser(),
        ];
    }

    public function logout(): void
    {
        Session::destroy();
    }

    public function currentUser(): ?array
    {
        return Session::getUser();
    }
}
