<?php

declare(strict_types=1);

/**
 * Script de inicialización de colecciones, validadores JSON Schema e índices en MongoDB.
 * Ejecutar desde CLI: php database/init_indexes.php
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/config/app.php';

use App\Config\DatabaseConnection;

try {
    $db = DatabaseConnection::getDatabase();
    DatabaseConnection::ping();
    echo "[OK] Conexión exitosa a MongoDB ({$db->getDatabaseName()}).\n";

    $existing = [];
    foreach ($db->listCollections() as $colInfo) {
        $existing[] = $colInfo->getName();
    }

    // 1. Colección usuarios con validación JSON Schema
    if (!in_array('usuarios', $existing, true)) {
        $db->createCollection('usuarios', [
            'validator' => [
                '$jsonSchema' => [
                    'bsonType' => 'object',
                    'required' => ['nombre', 'email', 'password_hash', 'rol', 'activo'],
                    'properties' => [
                        'nombre' => ['bsonType' => 'string'],
                        'email' => ['bsonType' => 'string'],
                        'password_hash' => ['bsonType' => 'string'],
                        'rol' => ['enum' => ['admin_tecnico', 'usuario_final']],
                        'activo' => ['bsonType' => 'bool'],
                    ],
                ],
            ],
        ]);
        echo "[OK] Colección 'usuarios' creada con JSON Schema.\n";
    }

    // 2. Colección activos con validación JSON Schema
    if (!in_array('activos', $existing, true)) {
        $db->createCollection('activos', [
            'validator' => [
                '$jsonSchema' => [
                    'bsonType' => 'object',
                    'required' => ['codigo', 'nombre', 'categoria', 'marca', 'modelo', 'numero_serie', 'ubicacion', 'estado'],
                    'properties' => [
                        'codigo' => ['bsonType' => 'string'],
                        'nombre' => ['bsonType' => 'string'],
                        'categoria' => ['enum' => ['Laptops', 'Impresoras', 'Proyectores', 'Switches', 'Otros dispositivos tecnológicos']],
                        'estado' => ['enum' => ['Operativo', 'En Mantenimiento', 'Con Falla', 'Dado de Baja']],
                    ],
                ],
            ],
        ]);
        echo "[OK] Colección 'activos' creada con JSON Schema.\n";
    }

    // 3. Colección tickets con validación JSON Schema (documentos anidados para comentarios e historial)
    if (!in_array('tickets', $existing, true)) {
        $db->createCollection('tickets', [
            'validator' => [
                '$jsonSchema' => [
                    'bsonType' => 'object',
                    'required' => ['codigo_ticket', 'titulo', 'prioridad', 'estado', 'activo_id', 'solicitante_id', 'sla_horas', 'fecha_creacion', 'fecha_limite_sla'],
                    'properties' => [
                        'codigo_ticket' => ['bsonType' => 'string'],
                        'prioridad' => ['enum' => ['Crítica', 'Alta', 'Media', 'Baja']],
                        'estado' => ['enum' => ['Abierto', 'En Proceso', 'Resuelto', 'Cerrado']],
                        'comentarios' => ['bsonType' => 'array'],
                        'historial_estados' => ['bsonType' => 'array'],
                    ],
                ],
            ],
        ]);
        echo "[OK] Colección 'tickets' creada con JSON Schema.\n";
    }

    // Índices para usuarios
    $db->selectCollection('usuarios')->createIndex(['email' => 1], ['unique' => true, 'name' => 'idx_usuarios_email_unique']);
    $db->selectCollection('usuarios')->createIndex(['rol' => 1, 'activo' => 1], ['name' => 'idx_usuarios_rol_activo']);

    // Índices para activos
    $db->selectCollection('activos')->createIndex(['codigo' => 1], ['unique' => true, 'name' => 'idx_activos_codigo_unique']);
    $db->selectCollection('activos')->createIndex(['numero_serie' => 1], ['unique' => true, 'name' => 'idx_activos_serie_unique']);
    $db->selectCollection('activos')->createIndex(['categoria' => 1, 'estado' => 1], ['name' => 'idx_activos_cat_estado']);

    // Índices para tickets
    $db->selectCollection('tickets')->createIndex(['codigo_ticket' => 1], ['unique' => true, 'name' => 'idx_tickets_codigo_unique']);
    $db->selectCollection('tickets')->createIndex(['solicitante_id' => 1, 'fecha_creacion' => -1], ['name' => 'idx_tickets_solicitante']);
    $db->selectCollection('tickets')->createIndex(['tecnico_id' => 1, 'estado' => 1], ['name' => 'idx_tickets_tecnico_estado']);
    $db->selectCollection('tickets')->createIndex(['activo_id' => 1, 'fecha_creacion' => -1], ['name' => 'idx_tickets_activo']);
    $db->selectCollection('tickets')->createIndex(['estado' => 1, 'fecha_limite_sla' => 1], ['name' => 'idx_tickets_sla']);

    echo "[OK] Índices creados/verificados correctamente.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
