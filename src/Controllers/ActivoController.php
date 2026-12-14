<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Models\ActivoModel;
use App\Models\TicketModel;
use App\Services\QrService;

class ActivoController
{
    private ?ActivoModel $activoModel = null;
    private ?TicketModel $ticketModel = null;
    private ?QrService $qrService = null;

    private function activos(): ActivoModel
    {
        return $this->activoModel ??= new ActivoModel();
    }

    private function tickets(): TicketModel
    {
        return $this->ticketModel ??= new TicketModel();
    }

    private function qr(): QrService
    {
        return $this->qrService ??= new QrService();
    }

    public function index(): never
    {
        $user = AuthMiddleware::handle();

        // Consulta directa por código QR (ej. GET /api/activos?codigo=ACT-LAB01-001)
        if (!empty($_GET['codigo'])) {
            $this->showByCodigo(Validator::sanitizeString($_GET['codigo']), $user);
        }

        $filters = [
            'categoria' => Validator::sanitizeString($_GET['categoria'] ?? ''),
            'estado' => Validator::sanitizeString($_GET['estado'] ?? ''),
            'search' => Validator::sanitizeString($_GET['search'] ?? ''),
        ];

        $activos = $this->activos()->findAll($filters);
        Response::success(['activos' => $activos], 'Listado de activos obtenido.', 200);
    }

    public function showByCodigo(string $codigo, ?array $user = null): never
    {
        $user = $user ?? AuthMiddleware::handle();
        $activo = $this->activos()->findByCodigo($codigo);

        if ($activo === null) {
            Response::error("No se encontró ningún activo con el código '{$codigo}'.", 404);
        }

        $activo['qr_data_uri'] = $this->qr()->getDataUri($activo['codigo']);
        $tickets = $this->tickets()->findByActivoId($activo['id']);

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL) {
            // El Usuario Final ve sus propios tickets del equipo y el resumen general de incidencias previas
            $misTickets = array_values(array_filter(
                $tickets,
                fn(array $t): bool => ($t['solicitante_id'] ?? '') === $user['id']
            ));
            $resumenHistorial = array_map(fn(array $t): array => [
                'codigo_ticket' => $t['codigo_ticket'],
                'titulo' => $t['titulo'],
                'estado' => $t['estado'],
                'prioridad' => $t['prioridad'],
                'fecha_creacion' => $t['fecha_creacion'],
                'es_propio' => ($t['solicitante_id'] ?? '') === $user['id'],
            ], $tickets);

            Response::success([
                'activo' => $activo,
                'historial_tickets' => $resumenHistorial,
                'mis_tickets_activo' => $misTickets,
                'total_incidencias' => count($tickets),
            ], 'Activo consultado por QR correctamente.', 200);
        }

        Response::success([
            'activo' => $activo,
            'historial_tickets' => $tickets,
            'total_incidencias' => count($tickets),
        ], 'Activo e historial obtenidos correctamente.', 200);
    }

    public function show(string $id): never
    {
        $user = AuthMiddleware::handle();
        $activo = $this->activos()->findById($id);
        if ($activo === null) {
            Response::error('Activo tecnológico no encontrado.', 404);
        }

        $activo['qr_data_uri'] = $this->qr()->getDataUri($activo['codigo']);
        $tickets = $this->tickets()->findByActivoId($activo['id']);

        if ($user['rol'] === RoleMiddleware::ROL_USUARIO_FINAL) {
            $tickets = array_values(array_filter(
                $tickets,
                fn(array $t): bool => ($t['solicitante_id'] ?? '') === $user['id']
            ));
        }

        Response::success([
            'activo' => $activo,
            'historial_tickets' => $tickets,
        ], 'Detalle de activo obtenido.', 200);
    }

    public function downloadQr(string $id): never
    {
        AuthMiddleware::handle();
        $activo = $this->activos()->findById($id);
        if ($activo === null) {
            Response::error('Activo tecnológico no encontrado.', 404);
        }

        $pngBytes = $this->qr()->getBinaryPng($activo['codigo']);
        $inline = isset($_GET['inline']) && $_GET['inline'] === '1';
        $disposition = $inline ? 'inline' : 'attachment';
        $filename = 'QR-' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $activo['codigo']) . '.png';

        header('Content-Type: image/png');
        header("Content-Disposition: {$disposition}; filename=\"{$filename}\"");
        header('Content-Length: ' . strlen($pngBytes));
        echo $pngBytes;
        exit;
    }

    public function store(): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $body = Validator::getJsonBody();
        $errors = Validator::requireFields($body, [
            'codigo' => 'Identificador único',
            'nombre' => 'Nombre del equipo',
            'categoria' => 'Categoría',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'numero_serie' => 'Número de serie',
            'ubicacion' => 'Ubicación',
        ]);

        $categoria = Validator::sanitizeString($body['categoria'] ?? '');
        if ($categoria !== '' && !Validator::inEnum($categoria, ActivoModel::CATEGORIAS)) {
            $errors['categoria'] = 'Categoría no válida. Permitidas: ' . implode(', ', ActivoModel::CATEGORIAS);
        }

        $estado = Validator::sanitizeString($body['estado'] ?? 'Operativo');
        if (!Validator::inEnum($estado, ActivoModel::ESTADOS)) {
            $errors['estado'] = 'Estado no válido. Permitidos: ' . implode(', ', ActivoModel::ESTADOS);
        }

        if (!empty($errors)) {
            Response::error('Error de validación al registrar el activo.', 400, $errors);
        }

        $codigo = mb_strtoupper(Validator::sanitizeString($body['codigo']));
        $serie = mb_strtoupper(Validator::sanitizeString($body['numero_serie']));

        $dup = $this->activos()->findDuplicate($codigo, $serie);
        if ($dup !== null) {
            Response::error($dup, 409);
        }

        $qr = $this->qr()->generateForAsset($codigo, $codigo);

        $created = $this->activos()->create([
            'codigo' => $codigo,
            'nombre' => Validator::sanitizeString($body['nombre']),
            'categoria' => $categoria,
            'marca' => Validator::sanitizeString($body['marca']),
            'modelo' => Validator::sanitizeString($body['modelo']),
            'numero_serie' => $serie,
            'ubicacion' => Validator::sanitizeString($body['ubicacion']),
            'estado' => $estado,
            'qr_contenido' => $qr['qr_contenido'],
            'qr_imagen_path' => $qr['qr_imagen_path'],
        ]);

        $created['qr_data_uri'] = $qr['data_uri'];
        Response::success(['activo' => $created], 'Activo registrado y código QR generado.', 201);
    }

    public function update(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $existing = $this->activos()->findById($id);
        if ($existing === null) {
            Response::error('Activo tecnológico no encontrado.', 404);
        }

        $body = Validator::getJsonBody();
        $errors = Validator::requireFields($body, [
            'codigo' => 'Identificador único',
            'nombre' => 'Nombre del equipo',
            'categoria' => 'Categoría',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'numero_serie' => 'Número de serie',
            'ubicacion' => 'Ubicación',
            'estado' => 'Estado',
        ]);

        $categoria = Validator::sanitizeString($body['categoria'] ?? '');
        if ($categoria !== '' && !Validator::inEnum($categoria, ActivoModel::CATEGORIAS)) {
            $errors['categoria'] = 'Categoría no válida.';
        }
        $estado = Validator::sanitizeString($body['estado'] ?? '');
        if ($estado !== '' && !Validator::inEnum($estado, ActivoModel::ESTADOS)) {
            $errors['estado'] = 'Estado no válido.';
        }

        if (!empty($errors)) {
            Response::error('Error de validación al actualizar el activo.', 400, $errors);
        }

        $codigo = mb_strtoupper(Validator::sanitizeString($body['codigo']));
        $serie = mb_strtoupper(Validator::sanitizeString($body['numero_serie']));

        $dup = $this->activos()->findDuplicate($codigo, $serie, $id);
        if ($dup !== null) {
            Response::error($dup, 409);
        }

        if ($codigo !== $existing['codigo']) {
            $this->qr()->deleteQrFile($existing['codigo']);
        }
        $qr = $this->qr()->generateForAsset($codigo, $codigo);

        $updated = $this->activos()->update($id, [
            'codigo' => $codigo,
            'nombre' => Validator::sanitizeString($body['nombre']),
            'categoria' => $categoria,
            'marca' => Validator::sanitizeString($body['marca']),
            'modelo' => Validator::sanitizeString($body['modelo']),
            'numero_serie' => $serie,
            'ubicacion' => Validator::sanitizeString($body['ubicacion']),
            'estado' => $estado,
            'qr_contenido' => $qr['qr_contenido'],
            'qr_imagen_path' => $qr['qr_imagen_path'],
        ]);

        if ($updated !== null) {
            $updated['qr_data_uri'] = $qr['data_uri'];
        }

        Response::success(['activo' => $updated], 'Activo actualizado correctamente.', 200);
    }

    public function destroy(string $id): never
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireAdminTecnico($user);

        $existing = $this->activos()->findById($id);
        if ($existing === null) {
            Response::error('Activo tecnológico no encontrado.', 404);
        }

        $deleted = $this->activos()->delete($id);
        if ($deleted) {
            $this->qr()->deleteQrFile($existing['codigo']);
        }

        Response::success(null, 'Activo eliminado correctamente.', 200);
    }
}
