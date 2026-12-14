<?php

declare(strict_types=1);

/**
 * Exporta las colecciones actuales de MongoDB a archivos JSON en database/export/
 * Ejecutar desde CLI: php database/export_json.php
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/config/app.php';

use App\Config\DatabaseConnection;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;

function toExtendedJson(mixed $value): mixed
{
    if ($value instanceof ObjectId) {
        return ['$oid' => (string) $value];
    }
    if ($value instanceof UTCDateTime) {
        return ['$date' => $value->toDateTime()->format('c')];
    }
    if ($value instanceof BSONDocument || $value instanceof BSONArray) {
        $value = $value->getArrayCopy();
    }
    if (is_array($value)) {
        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = toExtendedJson($v);
        }
        return $out;
    }
    return $value;
}

try {
    $db = DatabaseConnection::getDatabase();
    $exportDir = __DIR__ . '/export';
    if (!is_dir($exportDir)) {
        mkdir($exportDir, 0775, true);
    }

    foreach (['usuarios', 'activos', 'tickets'] as $colName) {
        $docs = [];
        foreach ($db->selectCollection($colName)->find() as $doc) {
            $docs[] = toExtendedJson($doc);
        }
        $file = $exportDir . '/' . $colName . '.json';
        file_put_contents($file, json_encode($docs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        echo "[OK] Exportados " . count($docs) . " documentos a database/export/{$colName}.json\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
