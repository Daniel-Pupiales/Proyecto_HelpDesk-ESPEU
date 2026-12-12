<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$rootDir = dirname(__DIR__);

if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv::createImmutable($rootDir);
    $dotenv->safeLoad();
}

$timezone = $_ENV['APP_TIMEZONE'] ?? 'America/Guayaquil';
date_default_timezone_set($timezone);

return [
    'app_name' => $_ENV['APP_NAME'] ?? 'HelpDesk ESPEU',
    'app_env' => $_ENV['APP_ENV'] ?? 'development',
    'app_debug' => filter_var($_ENV['APP_DEBUG'] ?? 'true', FILTER_VALIDATE_BOOLEAN),
    'timezone' => $timezone,
    'mongodb' => [
        'uri' => $_ENV['MONGODB_URI'] ?? 'mongodb://127.0.0.1:27017',
        'db' => $_ENV['MONGODB_DB'] ?? 'helpdesk_espeu',
    ],
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'HELPDESK_ESPEU_SESSID',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 28800),
        'secure' => filter_var($_ENV['SESSION_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
    ],
    'sla' => [
        'prioridades_horas' => [
            'Crítica' => (int) ($_ENV['SLA_CRITICA_HORAS'] ?? 2),
            'Alta' => (int) ($_ENV['SLA_ALTA_HORAS'] ?? 4),
            'Media' => (int) ($_ENV['SLA_MEDIA_HORAS'] ?? 12),
            'Baja' => (int) ($_ENV['SLA_BAJA_HORAS'] ?? 24),
        ],
        'umbral_amarillo_porcentaje' => (int) ($_ENV['SLA_UMBRAL_AMARILLO_PORCENTAJE'] ?? 25),
    ],
];
