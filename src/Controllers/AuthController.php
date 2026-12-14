<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;

class AuthController
{
    private ?AuthService $authService = null;

    private function authService(): AuthService
    {
        return $this->authService ??= new AuthService();
    }

    public function login(): never
    {
        $body = Validator::getJsonBody();
        $errors = Validator::requireFields($body, [
            'email' => 'Correo electrónico',
            'password' => 'Contraseña',
        ]);

        if (!empty($errors)) {
            Response::error('Datos de inicio de sesión incompletos.', 400, $errors);
        }

        $email = Validator::sanitizeString($body['email']);
        $password = (string) $body['password'];

        if (!Validator::isValidEmail($email)) {
            Response::error('El formato del correo electrónico no es válido.', 400, [
                'email' => 'Ingrese un correo electrónico válido.',
            ]);
        }

        $result = $this->authService()->attemptLogin($email, $password);
        if (!$result['ok']) {
            Response::error($result['message'], $result['status']);
        }

        Response::success(['user' => $result['user']], 'Inicio de sesión exitoso.', 200);
    }

    public function logout(): never
    {
        $this->authService()->logout();
        Response::success(null, 'Sesión cerrada correctamente.', 200);
    }

    public function me(): never
    {
        $user = AuthMiddleware::handle();
        Response::success(['user' => $user], 'Sesión activa.', 200);
    }
}
