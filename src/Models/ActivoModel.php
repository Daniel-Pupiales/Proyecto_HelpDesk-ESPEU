<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\DatabaseConnection;
use MongoDB\BSON\Regex;
use MongoDB\Collection;

class ActivoModel extends BaseModel
{
    public const CATEGORIAS = [
        'Laptops',
        'Impresoras',
        'Proyectores',
        'Switches',
        'Otros dispositivos tecnológicos',
    ];

    public const ESTADOS = [
        'Operativo',
        'En Mantenimiento',
        'Con Falla',
        'Dado de Baja',
    ];

    private Collection $collection;

    public function __construct()
    {
        $this->collection = DatabaseConnection::collection('activos');
    }

    public function findAll(array $filters = []): array
    {
        $query = [];
        if (!empty($filters['categoria'])) {
            $query['categoria'] = $filters['categoria'];
        }
        if (!empty($filters['estado'])) {
            $query['estado'] = $filters['estado'];
        }
        if (!empty($filters['search'])) {
            $pattern = new Regex(preg_quote(trim($filters['search']), '/'), 'i');
            $query['$or'] = [
                ['codigo' => $pattern],
                ['nombre' => $pattern],
                ['marca' => $pattern],
                ['modelo' => $pattern],
                ['numero_serie' => $pattern],
                ['ubicacion' => $pattern],
            ];
        }

        $cursor = $this->collection->find($query, ['sort' => ['fecha_registro' => -1]]);
        $items = [];
        foreach ($cursor as $doc) {
            $items[] = self::normalizeDocument($doc);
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
        return $doc ? self::normalizeDocument($doc) : null;
    }

    public function findByCodigo(string $codigo): ?array
    {
        $clean = mb_strtoupper(trim($codigo));
        $doc = $this->collection->findOne(['codigo' => $clean]);
        return $doc ? self::normalizeDocument($doc) : null;
    }

    public function findDuplicate(string $codigo, string $numeroSerie, ?string $excludeId = null): ?string
    {
        $codigoNorm = mb_strtoupper(trim($codigo));
        $serieNorm = mb_strtoupper(trim($numeroSerie));

        $excludeOid = $excludeId ? self::toObjectId($excludeId) : null;

        $codigoQuery = ['codigo' => $codigoNorm];
        if ($excludeOid !== null) {
            $codigoQuery['_id'] = ['$ne' => $excludeOid];
        }
        if ($this->collection->findOne($codigoQuery)) {
            return "Ya existe un activo registrado con el código '{$codigoNorm}'.";
        }

        $serieQuery = ['numero_serie' => $serieNorm];
        if ($excludeOid !== null) {
            $serieQuery['_id'] = ['$ne' => $excludeOid];
        }
        if ($this->collection->findOne($serieQuery)) {
            return "Ya existe un activo registrado con el número de serie '{$serieNorm}'.";
        }

        return null;
    }

    public function create(array $data): array
    {
        $now = self::nowUtc();
        $codigo = mb_strtoupper(trim($data['codigo']));

        $document = [
            'codigo' => $codigo,
            'nombre' => trim($data['nombre']),
            'categoria' => trim($data['categoria']),
            'marca' => trim($data['marca']),
            'modelo' => trim($data['modelo']),
            'numero_serie' => mb_strtoupper(trim($data['numero_serie'])),
            'ubicacion' => trim($data['ubicacion']),
            'estado' => trim($data['estado'] ?? 'Operativo'),
            'qr_contenido' => $data['qr_contenido'] ?? $codigo,
            'qr_imagen_path' => $data['qr_imagen_path'] ?? '',
            'fecha_registro' => $now,
            'updated_at' => $now,
        ];

        $result = $this->collection->insertOne($document);
        return $this->findById((string) $result->getInsertedId()) ?? [];
    }

    public function update(string $id, array $data): ?array
    {
        $oid = self::toObjectId($id);
        if ($oid === null) {
            return null;
        }

        $updateFields = ['updated_at' => self::nowUtc()];
        $map = ['nombre', 'categoria', 'marca', 'modelo', 'ubicacion', 'estado', 'qr_contenido', 'qr_imagen_path'];
        foreach ($map as $field) {
            if (array_key_exists($field, $data)) {
                $updateFields[$field] = trim((string) $data[$field]);
            }
        }
        if (array_key_exists('codigo', $data)) {
            $updateFields['codigo'] = mb_strtoupper(trim((string) $data['codigo']));
        }
        if (array_key_exists('numero_serie', $data)) {
            $updateFields['numero_serie'] = mb_strtoupper(trim((string) $data['numero_serie']));
        }

        $this->collection->updateOne(['_id' => $oid], ['$set' => $updateFields]);
        return $this->findById($id);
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
