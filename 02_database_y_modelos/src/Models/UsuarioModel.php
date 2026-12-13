<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\DatabaseConnection;
use App\Middleware\RoleMiddleware;
use MongoDB\Collection;

class UsuarioModel extends BaseModel
{
    private Collection $collection;

    public function __construct()
    {
        $this->collection = DatabaseConnection::collection('usuarios');
    }

    public function findByEmail(string $email): ?array
    {
        $doc = $this->collection->findOne(['email' => mb_strtolower(trim($email))]);
        return $doc ? self::normalizeDocument($doc) : null;
    }

    public function findById(string $id, bool $includePassword = false): ?array
    {
        $oid = self::toObjectId($id);
        if ($oid === null) {
            return null;
        }
        $options = $includePassword ? [] : ['projection' => ['password_hash' => 0]];
        $doc = $this->collection->findOne(['_id' => $oid], $options);
        return $doc ? self::normalizeDocument($doc) : null;
    }

    public function listAll(array $filters = []): array
    {
        $query = [];
        if (!empty($filters['rol'])) {
            $query['rol'] = $filters['rol'];
        }
        if (isset($filters['activo']) && $filters['activo'] !== '') {
            $query['activo'] = (bool) $filters['activo'];
        }

        $cursor = $this->collection->find($query, [
            'projection' => ['password_hash' => 0],
            'sort' => ['nombre' => 1],
        ]);

        $items = [];
        foreach ($cursor as $doc) {
            $items[] = self::normalizeDocument($doc);
        }
        return $items;
    }

    public function listTecnicos(bool $onlyActive = false): array
    {
        $filters = ['rol' => RoleMiddleware::ROL_ADMIN_TECNICO];
        if ($onlyActive) {
            $filters['activo'] = true;
        }
        return $this->listAll($filters);
    }

    public function create(array $data): array
    {
        $now = self::nowUtc();
        $document = [
            'nombre' => trim($data['nombre']),
            'email' => mb_strtolower(trim($data['email'])),
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'rol' => $data['rol'],
            'departamento' => trim($data['departamento'] ?? 'Soporte TI'),
            'especialidad' => trim($data['especialidad'] ?? ''),
            'telefono' => trim($data['telefono'] ?? ''),
            'activo' => (bool) ($data['activo'] ?? true),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $result = $this->collection->insertOne($document);
        $created = $this->findById((string) $result->getInsertedId());
        return $created ?? [];
    }

    public function update(string $id, array $data): ?array
    {
        $oid = self::toObjectId($id);
        if ($oid === null) {
            return null;
        }

        $updateFields = ['updated_at' => self::nowUtc()];
        foreach (['nombre', 'departamento', 'especialidad', 'telefono'] as $field) {
            if (array_key_exists($field, $data)) {
                $updateFields[$field] = trim((string) $data[$field]);
            }
        }
        if (array_key_exists('email', $data)) {
            $updateFields['email'] = mb_strtolower(trim((string) $data['email']));
        }
        if (array_key_exists('activo', $data)) {
            $updateFields['activo'] = (bool) $data['activo'];
        }
        if (!empty($data['password'])) {
            $updateFields['password_hash'] = password_hash((string) $data['password'], PASSWORD_BCRYPT);
        }

        $this->collection->updateOne(['_id' => $oid], ['$set' => $updateFields]);
        return $this->findById($id);
    }

    public function setActiveStatus(string $id, bool $activo): ?array
    {
        return $this->update($id, ['activo' => $activo]);
    }
}
