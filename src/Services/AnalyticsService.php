<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\DatabaseConnection;
use MongoDB\Collection;

class AnalyticsService
{
    private Collection $ticketsCollection;

    public function __construct()
    {
        $this->ticketsCollection = DatabaseConnection::collection('tickets');
    }

    public function getDashboardData(string $periodo = 'semana'): array
    {
        return [
            'kpis' => $this->getKpis(),
            'por_estado' => $this->getTicketsByStatus(),
            'por_tecnico' => $this->getTicketsByTechnician(),
            'sla_tendencia' => $this->getSlaTrend($periodo),
            'periodo' => $periodo,
        ];
    }

    public function getKpis(): array
    {
        $pipeline = [
            [
                '$addFields' => [
                    '_es_incumplido' => [
                        '$cond' => [
                            ['$in' => ['$estado', ['Resuelto', 'Cerrado']]],
                            ['$gt' => ['$fecha_resolucion', '$fecha_limite_sla']],
                            ['$gt' => ['$$NOW', '$fecha_limite_sla']],
                        ],
                    ],
                ],
            ],
            [
                '$group' => [
                    '_id' => null,
                    'total' => ['$sum' => 1],
                    'abiertos' => ['$sum' => ['$cond' => [['$eq' => ['$estado', 'Abierto']], 1, 0]]],
                    'en_proceso' => ['$sum' => ['$cond' => [['$eq' => ['$estado', 'En Proceso']], 1, 0]]],
                    'resueltos' => ['$sum' => ['$cond' => [['$in' => ['$estado', ['Resuelto', 'Cerrado']]], 1, 0]]],
                    'cerrados' => ['$sum' => ['$cond' => [['$eq' => ['$estado', 'Cerrado']], 1, 0]]],
                    'sla_incumplidos' => ['$sum' => ['$cond' => ['$_es_incumplido', 1, 0]]],
                ],
            ],
            [
                '$project' => [
                    '_id' => 0,
                    'total' => 1,
                    'abiertos' => 1,
                    'en_proceso' => 1,
                    'resueltos' => 1,
                    'cerrados' => 1,
                    'sla_incumplidos' => 1,
                ],
            ],
        ];

        $result = $this->ticketsCollection->aggregate($pipeline)->toArray();
        if (empty($result)) {
            return [
                'total' => 0,
                'abiertos' => 0,
                'en_proceso' => 0,
                'resueltos' => 0,
                'cerrados' => 0,
                'sla_incumplidos' => 0,
            ];
        }

        return (array) $result[0];
    }

    public function getTicketsByStatus(): array
    {
        $pipeline = [
            [
                '$group' => [
                    '_id' => '$estado',
                    'cantidad' => ['$sum' => 1],
                ],
            ],
            [
                '$project' => [
                    '_id' => 0,
                    'estado' => '$_id',
                    'cantidad' => 1,
                ],
            ],
        ];

        $rows = $this->ticketsCollection->aggregate($pipeline)->toArray();
        $map = [
            'Abierto' => 0,
            'En Proceso' => 0,
            'Resuelto' => 0,
            'Cerrado' => 0,
        ];

        foreach ($rows as $row) {
            $estado = (string) ($row['estado'] ?? '');
            if (array_key_exists($estado, $map)) {
                $map[$estado] = (int) $row['cantidad'];
            }
        }

        $formatted = [];
        foreach ($map as $estado => $cantidad) {
            $formatted[] = ['estado' => $estado, 'cantidad' => $cantidad];
        }
        return $formatted;
    }

    public function getTicketsByTechnician(): array
    {
        $pipeline = [
            [
                '$match' => [
                    'tecnico_id' => ['$ne' => null],
                ],
            ],
            [
                '$lookup' => [
                    'from' => 'usuarios',
                    'localField' => 'tecnico_id',
                    'foreignField' => '_id',
                    'as' => 'tecnico_doc',
                ],
            ],
            [
                '$unwind' => [
                    'path' => '$tecnico_doc',
                    'preserveNullAndEmptyArrays' => true,
                ],
            ],
            [
                '$group' => [
                    '_id' => '$tecnico_id',
                    'tecnico' => [
                        '$first' => [
                            '$ifNull' => ['$tecnico_doc.nombre', '$tecnico_nombre'],
                        ],
                    ],
                    'total' => ['$sum' => 1],
                    'resueltos' => [
                        '$sum' => [
                            '$cond' => [
                                ['$in' => ['$estado', ['Resuelto', 'Cerrado']]],
                                1,
                                0,
                            ],
                        ],
                    ],
                    'activos' => [
                        '$sum' => [
                            '$cond' => [
                                ['$in' => ['$estado', ['Abierto', 'En Proceso']]],
                                1,
                                0,
                            ],
                        ],
                    ],
                ],
            ],
            ['$sort' => ['total' => -1, 'tecnico' => 1]],
            [
                '$project' => [
                    '_id' => 0,
                    'tecnico_id' => ['$toString' => '$_id'],
                    'tecnico' => 1,
                    'total' => 1,
                    'resueltos' => 1,
                    'activos' => 1,
                ],
            ],
        ];

        $rows = $this->ticketsCollection->aggregate($pipeline)->toArray();
        return array_map(fn($row) => (array) $row, $rows);
    }

    public function getSlaTrend(string $periodo = 'semana'): array
    {
        $dateFormat = $periodo === 'mes' ? '%Y-%m' : '%Y-S%V';

        $pipeline = [
            [
                '$addFields' => [
                    'periodo_clave' => [
                        '$dateToString' => [
                            'format' => $dateFormat,
                            'date' => '$fecha_creacion',
                            'timezone' => date_default_timezone_get(),
                        ],
                    ],
                    'sla_estado_calc' => [
                        '$cond' => [
                            ['$in' => ['$estado', ['Resuelto', 'Cerrado']]],
                            [
                                '$cond' => [
                                    ['$lte' => ['$fecha_resolucion', '$fecha_limite_sla']],
                                    'cumplido',
                                    'incumplido',
                                ],
                            ],
                            [
                                '$cond' => [
                                    ['$gt' => ['$$NOW', '$fecha_limite_sla']],
                                    'incumplido',
                                    'cumplido',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                '$group' => [
                    '_id' => '$periodo_clave',
                    'cumplidos' => ['$sum' => ['$cond' => [['$eq' => ['$sla_estado_calc', 'cumplido']], 1, 0]]],
                    'incumplidos' => ['$sum' => ['$cond' => [['$eq' => ['$sla_estado_calc', 'incumplido']], 1, 0]]],
                    'total' => ['$sum' => 1],
                ],
            ],
            ['$sort' => ['_id' => 1]],
            [
                '$project' => [
                    '_id' => 0,
                    'periodo' => '$_id',
                    'cumplidos' => 1,
                    'incumplidos' => 1,
                    'total' => 1,
                    'porcentaje_cumplimiento' => [
                        '$cond' => [
                            ['$gt' => ['$total', 0]],
                            ['$round' => [['$multiply' => [['$divide' => ['$cumplidos', '$total']], 100]], 1]],
                            0,
                        ],
                    ],
                ],
            ],
        ];

        $rows = $this->ticketsCollection->aggregate($pipeline)->toArray();
        return array_map(fn($row) => (array) $row, $rows);
    }
}
