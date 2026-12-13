<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\DatabaseConnection;
use App\Services\SlaService;
use DateTimeImmutable;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

class TicketModel extends BaseModel
{
    public const PRIORIDADES = ['Crítica', 'Alta', 'Media', 'Baja'];
    public const ESTADOS = ['Abierto', 'En Proceso', 'Resuelto', 'Cerrado'];

    private Collection $collection;

    public function __construct()
    {
        $this->collection = DatabaseConnection::collection('tickets');
    }

    public function generateNextCode(): string
    {
        $year = date('Y');
        $prefix = "TKT-{$year}-";
        $lastDoc = $this->collection->findOne(
            ['codigo_ticket' => new Regex('^' . preg_quote($prefix, '/'))],
            ['sort' => ['codigo_ticket' => -1], 'projection' => ['codigo_ticket' => 1]]
        );

        $nextNumber = 1;
        if ($lastDoc && !empty($lastDoc['codigo_ticket'])) {
            $parts = explode('-', (string) $lastDoc['codigo_ticket']);
            $lastNum = (int) end($parts);
            $nextNumber = $lastNum + 1;
        }

        return sprintf('%s%04d', $prefix, $nextNumber);
    }

    public function findAll(array $filters = []): array
    {
        $query = [];

        if (!empty($filters['solicitante_id'])) {
            $oid = self::toObjectId((string) $filters['solicitante_id']);
            if ($oid !== null) {
                $query['solicitante_id'] = $oid;
            }
        }
        if (!empty($filters['tecnico_id'])) {
            $oid = self::toObjectId((string) $filters['tecnico_id']);
            if ($oid !== null) {
                $query['tecnico_id'] = $oid;
            }
        }
        if (!empty($filters['activo_id'])) {
            $oid = self::toObjectId((string) $filters['activo_id']);
            if ($oid !== null) {
                $query['activo_id'] = $oid;
            }
        }
        if (!empty($filters['estado'])) {
            $query['estado'] = $filters['estado'];
        }
        if (!empty($filters['prioridad'])) {
            $query['prioridad'] = $filters['prioridad'];
        }
        if (!empty($filters['search'])) {
            $pattern = new Regex(preg_quote(trim((string) $filters['search']), '/'), 'i');
            $query['$or'] = [
                ['codigo_ticket' => $pattern],
                ['titulo' => $pattern],
                ['descripcion' => $pattern],
                ['activo_codigo' => $pattern],
                ['activo_nombre' => $pattern],
                ['solicitante_nombre' => $pattern],
                ['tecnico_nombre' => $pattern],
            ];
        }

        $cursor = $this->collection->find($query, ['sort' => ['fecha_creacion' => -1]]);
        $items = [];
        foreach ($cursor as $doc) {
            $normalized = self::normalizeDocument($doc);
            $normalized['sla'] = SlaService::evaluate($normalized);
            $items[] = $normalized;
        }
        return $items;
    }

    public function findById(string $id): ?array
    {
        $oid = self::toObjectId($id);
        if ($oid === null) {
            return null;
        }
        $doc = $this->collection->findOne(['_id' => $oid]);
        if (!$doc) {
            return null;
        }
        $normalized = self::normalizeDocument($doc);
        $normalized['sla'] = SlaService::evaluate($normalized);
        return $normalized;
    }

    public function findByActivoId(string $activoId): array
    {
        return $this->findAll(['activo_id' => $activoId]);
    }

    public function create(array $data, array $activo, array $solicitante, ?array $tecnico = null): array
    {
        $nowDt = new DateTimeImmutable('now');
        $nowUtc = self::toUtcDateTime($nowDt);

        $prioridad = $data['prioridad'];
        $slaHoras = SlaService::getHoursForPriority($prioridad);
        $limiteDt = SlaService::calculateDeadline($nowDt, $slaHoras);
        $limiteUtc = self::toUtcDateTime($limiteDt);

        $solicitanteOid = self::toObjectId($solicitante['id']);
        $activoOid = self::toObjectId($activo['id']);
        $tecnicoOid = $tecnico ? self::toObjectId($tecnico['id']) : null;

        $estadoInicial = 'Abierto';
        $historial = [
            [
                'estado_anterior' => null,
                'estado_nuevo' => $estadoInicial,
                'usuario_id' => $solicitanteOid,
                'usuario_nombre' => $solicitante['nombre'],
                'observacion' => $tecnico
                    ? "Ticket creado y asignado a {$tecnico['nombre']}."
                    : 'Ticket registrado en el sistema.',
                'fecha' => $nowUtc,
            ],
        ];

        $document = [
            'codigo_ticket' => $this->generateNextCode(),
            'titulo' => trim($data['titulo']),
            'descripcion' => trim($data['descripcion']),
            'prioridad' => $prioridad,
            'estado' => $estadoInicial,
            'activo_id' => $activoOid,
            'activo_codigo' => $activo['codigo'],
            'activo_nombre' => $activo['nombre'],
            'solicitante_id' => $solicitanteOid,
            'solicitante_nombre' => $solicitante['nombre'],
            'solicitante_email' => $solicitante['email'],
            'tecnico_id' => $tecnicoOid,
            'tecnico_nombre' => $tecnico['nombre'] ?? null,
            'sla_horas' => $slaHoras,
            'fecha_creacion' => $nowUtc,
            'fecha_limite_sla' => $limiteUtc,
            'fecha_primera_atencion' => null,
            'fecha_resolucion' => null,
            'sla_cumplido' => null,
            'comentarios' => [],
            'historial_estados' => $historial,
            'updated_at' => $nowUtc,
        ];

        $result = $this->collection->insertOne($document);
        return $this->findById((string) $result->getInsertedId()) ?? [];
    }

    public function assignTechnician(string $ticketId, array $tecnico, array $actor): ?array
    {
        $ticketOid = self::toObjectId($ticketId);
        $tecnicoOid = self::toObjectId($tecnico['id']);
        $actorOid = self::toObjectId($actor['id']);
        if ($ticketOid === null || $tecnicoOid === null) {
            return null;
        }

        $current = $this->findById($ticketId);
        if ($current === null) {
            return null;
        }

        $nowUtc = self::nowUtc();
        $historialEntry = [
            'estado_anterior' => $current['estado'],
            'estado_nuevo' => $current['estado'],
            'usuario_id' => $actorOid,
            'usuario_nombre' => $actor['nombre'],
            'observacion' => "Técnico asignado: {$tecnico['nombre']}.",
            'fecha' => $nowUtc,
        ];

        $this->collection->updateOne(
            ['_id' => $ticketOid],
            [
                '$set' => [
                    'tecnico_id' => $tecnicoOid,
                    'tecnico_nombre' => $tecnico['nombre'],
                    'updated_at' => $nowUtc,
                ],
                '$push' => [
                    'historial_estados' => $historialEntry,
                ],
            ]
        );

        return $this->findById($ticketId);
    }

    public function changeStatus(string $ticketId, string $nuevoEstado, array $actor, string $observacion = ''): ?array
    {
        $ticketOid = self::toObjectId($ticketId);
        $actorOid = self::toObjectId($actor['id']);
        if ($ticketOid === null) {
            return null;
        }

        $rawDoc = $this->collection->findOne(['_id' => $ticketOid]);
        if (!$rawDoc) {
            return null;
        }

        $nowDt = new DateTimeImmutable('now');
        $nowUtc = self::toUtcDateTime($nowDt);
        $estadoAnterior = (string) $rawDoc['estado'];

        $setFields = [
            'estado' => $nuevoEstado,
            'updated_at' => $nowUtc,
        ];

        if ($nuevoEstado === 'En Proceso' && empty($rawDoc['fecha_primera_atencion'])) {
            $setFields['fecha_primera_atencion'] = $nowUtc;
        }

        if (in_array($nuevoEstado, ['Resuelto', 'Cerrado'], true)) {
            $resolucionUtc = $rawDoc['fecha_resolucion'] instanceof UTCDateTime
                ? $rawDoc['fecha_resolucion']
                : $nowUtc;

            $limiteUtc = $rawDoc['fecha_limite_sla'] instanceof UTCDateTime
                ? $rawDoc['fecha_limite_sla']
                : $nowUtc;

            $resolucionTs = $resolucionUtc->toDateTime()->getTimestamp();
            $limiteTs = $limiteUtc->toDateTime()->getTimestamp();

            $setFields['fecha_resolucion'] = $resolucionUtc;
            $setFields['sla_cumplido'] = ($resolucionTs <= $limiteTs);
        } else {
            // Si el ticket se reabre a Abierto o En Proceso, el SLA vuelve a correr contra fecha_limite_sla
            $setFields['fecha_resolucion'] = null;
            $setFields['sla_cumplido'] = null;
        }

        $obsFinal = trim($observacion) !== ''
            ? trim($observacion)
            : "Cambio de estado de '{$estadoAnterior}' a '{$nuevoEstado}'.";

        $historialEntry = [
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $nuevoEstado,
            'usuario_id' => $actorOid,
            'usuario_nombre' => $actor['nombre'],
            'observacion' => $obsFinal,
            'fecha' => $nowUtc,
        ];

        $this->collection->updateOne(
            ['_id' => $ticketOid],
            [
                '$set' => $setFields,
                '$push' => [
                    'historial_estados' => $historialEntry,
                ],
            ]
        );

        return $this->findById($ticketId);
    }

    public function addComment(string $ticketId, array $actor, string $mensaje): ?array
    {
        $ticketOid = self::toObjectId($ticketId);
        $actorOid = self::toObjectId($actor['id']);
        if ($ticketOid === null) {
            return null;
        }

        $nowUtc = self::nowUtc();
        $comment = [
            'id' => bin2hex(random_bytes(8)),
            'usuario_id' => $actorOid,
            'usuario_nombre' => $actor['nombre'],
            'usuario_rol' => $actor['rol'],
            'mensaje' => trim($mensaje),
            'fecha' => $nowUtc,
        ];

        $result = $this->collection->updateOne(
            ['_id' => $ticketOid],
            [
                '$push' => ['comentarios' => $comment],
                '$set' => ['updated_at' => $nowUtc],
            ]
        );

        if ($result->getMatchedCount() === 0) {
            return null;
        }

        return $this->findById($ticketId);
    }

    public function delete(string $id): bool
    {
        $oid = self::toObjectId($id);
        if ($oid === null) {
            return false;
        }
        $result = $this->collection->deleteOne(['_id' => $oid]);
        return $result->getDeletedCount() > 0;
    }
}
