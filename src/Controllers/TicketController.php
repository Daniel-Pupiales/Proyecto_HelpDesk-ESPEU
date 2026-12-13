<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\ActivoModel;
use App\Models\TicketModel;
use App\Models\UsuarioModel;

class TicketController
{
    private ?TicketModel $ticketModel = null;
    private ?ActivoModel $activoModel = null;
    private ?UsuarioModel $usuarioModel = null;

    private function tickets(): TicketModel
    {
        return $this->ticketModel ??= new TicketModel();
    }

    private function activos(): ActivoModel
    {
        return $this->activoModel ??= new ActivoModel();
    }

    private function usuarios(): UsuarioModel
    {
        return $this->usuarioModel ??= new UsuarioModel();
    }

    public function index(): never
    {
        $user = AuthMiddleware::handle();

        $filters = [
            'estado' => Validator::sanitizeString($_GET['estado'] ?? ''),
            'prioridad' => Validator::sanitizeString($_GET['prioridad'] ?? ''),
            'activo_id' => Validator::sanitizeString($_GET['activo_id'] ?? ''),
            'search' => Validator::sanitizeString($_GET['search'] ?? ''),
        ];

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL) {
            // El Usuario Final solo consulta sus propios tickets
            $filters['solicitante_id'] = $user['id'];
        } elseif (!empty($_GET['tecnico_id'])) {
            $filters['tecnico_id'] = Validator::sanitizeString($_GET['tecnico_id']);
        }

        $tickets = $this->tickets()->findAll($filters);
        Response::success(['tickets' => $tickets], 'Listado de tickets obtenido.', 200);
    }

    public function show(string $id): never
    {
        $user = AuthMiddleware::handle();
        $ticket = $this->tickets()->findById($id);

        if ($ticket === null) {
            Response::error('Ticket no encontrado.', 404);
        }

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL && ($ticket['solicitante_id'] ?? '') !== $user['id']) {
            Response::error('No tiene permisos para consultar este ticket.', 403);
        }

        $activo = !empty($ticket['activo_id'])
            ? $this->activos()->findById((string) $ticket['activo_id'])
            : null;

        Response::success([
            'ticket' => $ticket,
            'activo' => $activo,
        ], 'Detalle del ticket obtenido.', 200);
    }

    public function store(): never
    {
        $user = AuthMiddleware::handle();
        $body = Validator::getJsonBody();

        $errors = Validator::requireFields($body, [
            'titulo' => 'Título de la incidencia',
            'descripcion' => 'Descripción detallada',
            'prioridad' => 'Prioridad',
        ]);

        $prioridad = Validator::sanitizeString($body['prioridad'] ?? '');
        if ($prioridad !== '' && !Validator::inEnum($prioridad, TicketModel::PRIORIDADES)) {
            $errors['prioridad'] = 'Prioridad no válida. Permitidas: ' . implode(', ', TicketModel::PRIORIDADES);
        }

        $activoId = Validator::sanitizeString($body['activo_id'] ?? '');
        $activoCodigo = Validator::sanitizeString($body['activo_codigo'] ?? '');
        if ($activoId === '' && $activoCodigo === '') {
            $errors['activo_id'] = 'Debe seleccionar o escanear un activo tecnológico.';
        }

        if (!empty($errors)) {
            Response::error('Error de validación al crear el ticket.', 400, $errors);
        }

        $activo = $activoId !== ''
            ? $this->activos()->findById($activoId)
            : $this->activos()->findByCodigo($activoCodigo);

        if ($activo === null) {
            Response::error('El activo seleccionado no existe en el inventario.', 404);
        }

        $tecnico = null;
        if (!empty($body['tecnico_id']) && $user['rol'] === RoleMiddleware::ROL_ADMIN_TECNICO) {
            $tec = $this->usuarios()->findById(Validator::sanitizeString($body['tecnico_id']));
            if ($tec === null || $tec['rol'] !== RoleMiddleware::ROL_ADMIN_TECNICO || empty($tec['activo'])) {
                Response::error('El técnico seleccionado no es válido o se encuentra inactivo.', 400);
            }
            $tecnico = $tec;
        }

        $solicitante = $this->usuarios()->findById($user['id']) ?? $user;
        $created = $this->tickets()->create([
            'titulo' => Validator::sanitizeString($body['titulo']),
            'descripcion' => Validator::sanitizeString($body['descripcion']),
            'prioridad' => $prioridad,
        ], $activo, $solicitante, $tecnico);

        Response::success(['ticket' => $created], 'Ticket registrado correctamente.', 201);
    }

    public function assign(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $ticket = $this->tickets()->findById($id);
        if ($ticket === null) {
            Response::error('Ticket no encontrado.', 404);
        }

        $body = Validator::getJsonBody();
        $tecnicoId = Validator::sanitizeString($body['tecnico_id'] ?? '');
        if ($tecnicoId === '') {
            Response::error('Debe seleccionar un técnico responsable.', 400);
        }

        $tecnico = $this->usuarios()->findById($tecnicoId);
        if ($tecnico === null || $tecnico['rol'] !== RoleMiddleware::ROL_ADMIN_TECNICO) {
            Response::error('Técnico no encontrado.', 404);
        }
        if (empty($tecnico['activo'])) {
            Response::error('No se puede asignar un técnico desactivado.', 400);
        }

        $updated = $this->tickets()->assignTechnician($id, $tecnico, $user);
        Response::success(['ticket' => $updated], 'Técnico asignado al ticket correctamente.', 200);
    }

    public function changeStatus(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $ticket = $this->tickets()->findById($id);
        if ($ticket === null) {
            Response::error('Ticket no encontrado.', 404);
        }

        $body = Validator::getJsonBody();
        $nuevoEstado = Validator::sanitizeString($body['estado'] ?? '');
        if (!Validator::inEnum($nuevoEstado, TicketModel::ESTADOS)) {
            Response::error('Estado no válido. Permitidos: ' . implode(', ', TicketModel::ESTADOS), 400);
        }

        $observacion = Validator::sanitizeString($body['observacion'] ?? '');
        $updated = $this->tickets()->changeStatus($id, $nuevoEstado, $user, $observacion);

        Response::success(['ticket' => $updated], "Estado del ticket actualizado a '{$nuevoEstado}'.", 200);
    }

    public function addComment(string $id): never
    {
        $user = AuthMiddleware::handle();
        $ticket = $this->tickets()->findById($id);
        if ($ticket === null) {
            Response::error('Ticket no encontrado.', 404);
        }

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL && ($ticket['solicitante_id'] ?? '') !== $user['id']) {
            Response::error('No tiene permisos para comentar en este ticket.', 403);
        }

        $body = Validator::getJsonBody();
        $mensaje = Validator::sanitizeString($body['mensaje'] ?? '');
        if ($mensaje === '') {
            Response::error('El comentario no puede estar vacío.', 400, [
                'mensaje' => 'Ingrese un mensaje.',
            ]);
        }

        $updated = $this->tickets()->addComment($id, $user, $mensaje);
        Response::success(['ticket' => $updated], 'Comentario agregado correctamente.', 201);
    }

    public function destroy(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        if ($this->tickets()->findById($id) === null) {
            Response::error('Ticket no encontrado.', 404);
        }

        $this->tickets()->delete($id);
        Response::success(null, 'Ticket eliminado correctamente.', 200);
    }
}
