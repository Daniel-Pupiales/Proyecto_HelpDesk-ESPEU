<?php

declare(strict_types=1);

namespace App\Config;

use MongoDB\Client;
use MongoDB\Collection;
use MongoDB\Database;
use RuntimeException;

class DatabaseConnection
{
    private static ?Client $client = null;
    private static ?Database $database = null;
    private static array $config = [];

    public static function getConfig(): array
    {
        if (empty(self::$config)) {
            self::$config = require dirname(__DIR__) . '/config/app.php';
        }
        return self::$config;
    }

    public static function getClient(): Client
    {
        if (self::$client === null) {
            if (!extension_loaded('mongodb')) {
                throw new RuntimeException(
                    'La extensión PHP ext-mongodb no está instalada o habilitada en php.ini.'
                );
            }
            $config = self::getConfig();
            $uri = $config['mongodb']['uri'];
            self::$client = new Client($uri, [
                'serverSelectionTimeoutMS' => 5000,
                'connectTimeoutMS' => 5000,
            ]);
        }
        return self::$client;
    }

    public static function getDatabase(): Database
    {
        if (self::$database === null) {
            $config = self::getConfig();
            $dbName = $config['mongodb']['db'];
            self::$database = self::getClient()->selectDatabase($dbName);
        }
        return self::$database;
    }

    public static function collection(string $name): Collection
    {
        return self::getDatabase()->selectCollection($name);
    }

    public static function ping(): bool
    {
        self::getDatabase()->command(['ping' => 1]);
        return true;
    }
}
