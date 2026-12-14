<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\UsuarioModel;

class UsuarioController
{
    private ?UsuarioModel $usuarioModel = null;

    private function usuarios(): UsuarioModel
    {
        return $this->usuarioModel ??= new UsuarioModel();
    }

    public function index(): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $filters = [];
        if (!empty($_GET['rol'])) {
            $filters['rol'] = Validator::sanitizeString($_GET['rol']);
        }
        if (isset($_GET['activo']) && $_GET['activo'] !== '') {
            $filters['activo'] = filter_var($_GET['activo'], FILTER_VALIDATE_BOOLEAN);
        }

        $usuarios = $this->usuarios()->listAll($filters);
        Response::success(['usuarios' => $usuarios], 'Listado de usuarios obtenido.', 200);
    }

    public function tecnicos(): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $onlyActive = isset($_GET['activos']) && filter_var($_GET['activos'], FILTER_VALIDATE_BOOLEAN);
        $tecnicos = $this->usuarios()->listTecnicos($onlyActive);

        Response::success(['tecnicos' => $tecnicos], 'Listado de técnicos obtenido.', 200);
    }

    public function store(): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $body = Validator::getJsonBody();
        $errors = Validator::requireFields($body, [
            'nombre' => 'Nombre completo',
            'email' => 'Correo electrónico',
            'password' => 'Contraseña',
        ]);

        $rol = Validator::sanitizeString($body['rol'] ?? RoleMiddleware::ROL_ADMIN_TECNICO);
        if (!Validator::inEnum($rol, RoleMiddleware::ROLES_VALIDOS)) {
            $errors['rol'] = 'El rol debe ser admin_tecnico o usuario_final.';
        }

        $email = Validator::sanitizeString($body['email'] ?? '');
        if ($email !== '' && !Validator::isValidEmail($email)) {
            $errors['email'] = 'Correo electrónico inválido.';
        }

        $password = (string) ($body['password'] ?? '');
        if ($password !== '' && strlen($password) < 6) {
            $errors['password'] = 'La contraseña debe tener al menos 6 caracteres.';
        }

        if (!empty($errors)) {
            Response::error('Error de validación al registrar usuario.', 400, $errors);
        }

        if ($this->usuarios()->findByEmail($email) !== null) {
            Response::error("Ya existe un usuario registrado con el correo '{$email}'.", 409);
        }

        $created = $this->usuarios()->create([
            'nombre' => Validator::sanitizeString($body['nombre']),
            'email' => $email,
            'password' => $password,
            'rol' => $rol,
            'departamento' => Validator::sanitizeString($body['departamento'] ?? 'Soporte TI'),
            'especialidad' => Validator::sanitizeString($body['especialidad'] ?? ''),
            'telefono' => Validator::sanitizeString($body['telefono'] ?? ''),
            'activo' => array_key_exists('activo', $body) ? (bool) $body['activo'] : true,
        ]);

        Response::success(['usuario' => $created], 'Usuario registrado correctamente.', 201);
    }

    public function update(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $existing = $this->usuarios()->findById($id);
        if ($existing === null) {
            Response::error('Usuario no encontrado.', 404);
        }

        $body = Validator::getJsonBody();
        $payload = [];

        if (isset($body['nombre'])) {
            $nombre = Validator::sanitizeString($body['nombre']);
            if ($nombre === '') {
                Response::error('El nombre no puede estar vacío.', 400);
            }
            $payload['nombre'] = $nombre;
        }
        if (isset($body['email'])) {
            $email = mb_strtolower(Validator::sanitizeString($body['email']));
            if (!Validator::isValidEmail($email)) {
                Response::error('Correo electrónico inválido.', 400);
            }
            $other = $this->usuarios()->findByEmail($email);
            if ($other !== null && $other['id'] !== $id) {
                Response::error("El correo '{$email}' ya pertenece a otro usuario.", 409);
            }
            $payload['email'] = $email;
        }
        if (isset($body['departamento'])) {
            $payload['departamento'] = Validator::sanitizeString($body['departamento']);
        }
        if (isset($body['especialidad'])) {
            $payload['especialidad'] = Validator::sanitizeString($body['especialidad']);
        }
        if (isset($body['telefono'])) {
            $payload['telefono'] = Validator::sanitizeString($body['telefono']);
        }
        if (!empty($body['password'])) {
            if (strlen((string) $body['password']) < 6) {
                Response::error('La nueva contraseña debe tener al menos 6 caracteres.', 400);
            }
            $payload['password'] = (string) $body['password'];
        }

        $updated = $this->usuarios()->update($id, $payload);
        Response::success(['usuario' => $updated], 'Usuario actualizado correctamente.', 200);
    }

    public function toggleStatus(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $existing = $this->usuarios()->findById($id);
        if ($existing === null) {
            Response::error('Técnico o usuario no encontrado.', 404);
        }

        $body = Validator::getJsonBody();
        if (!array_key_exists('activo', $body)) {
            Response::error("Debe especificar el campo booleano 'activo'.", 400);
        }

        $nuevoEstado = (bool) $body['activo'];
        if (!$nuevoEstado && $user['id'] === $id) {
            Response::error('No puede desactivar su propia cuenta mientras tiene la sesión activa.', 400);
        }

        $updated = $this->usuarios()->setActiveStatus($id, $nuevoEstado);
        $texto = $nuevoEstado ? 'activado' : 'desactivado';
        Response::success(['usuario' => $updated], "Usuario {$texto} correctamente.", 200);
    }
}
