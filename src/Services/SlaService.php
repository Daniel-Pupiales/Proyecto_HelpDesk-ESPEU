<?php

declare(strict_types=1);

namespace App\Services;

use DateInterval;
use DateTimeImmutable;

class SlaService
{
    private static ?array $slaConfig = null;

    private static function config(): array
    {
        if (self::$slaConfig === null) {
            $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
            self::$slaConfig = $appConfig['sla'];
        }
        return self::$slaConfig;
    }

    public static function getHoursForPriority(string $prioridad): int
    {
        $map = self::config()['prioridades_horas'];
        return (int) ($map[$prioridad] ?? $map['Media'] ?? 12);
    }

    public static function calculateDeadline(DateTimeImmutable $createdAt, int $slaHoras): DateTimeImmutable
    {
        return $createdAt->add(new DateInterval("PT{$slaHoras}H"));
    }

    public static function evaluate(array $ticket, ?DateTimeImmutable $referenceNow = null): array
    {
        $now = $referenceNow ?? new DateTimeImmutable('now');
        $nowTs = $now->getTimestamp();

        $createdTs = !empty($ticket['fecha_creacion'])
            ? (new DateTimeImmutable((string) $ticket['fecha_creacion']))->getTimestamp()
            : $nowTs;

        $slaHoras = (int) ($ticket['sla_horas'] ?? self::getHoursForPriority((string) ($ticket['prioridad'] ?? 'Media')));
        $limitTs = !empty($ticket['fecha_limite_sla'])
            ? (new DateTimeImmutable((string) $ticket['fecha_limite_sla']))->getTimestamp()
            : ($createdTs + ($slaHoras * 3600));

        $totalSlaSec = max(1, $limitTs - $createdTs);
        $estado = (string) ($ticket['estado'] ?? 'Abierto');
        $isClosedOrResolved = in_array($estado, ['Resuelto', 'Cerrado'], true);

        if ($isClosedOrResolved && !empty($ticket['fecha_resolucion'])) {
            $resolvedTs = (new DateTimeImmutable((string) $ticket['fecha_resolucion']))->getTimestamp();
            $elapsedSec = max(0, $resolvedTs - $createdTs);
            $remainingSec = $limitTs - $resolvedTs;
            $cumplido = $resolvedTs <= $limitTs;

            $semaforo = $cumplido ? 'verde' : 'rojo';
            $estadoSla = $cumplido ? 'SLA Cumplido' : 'SLA Incumplido';
            $porcentajeConsumido = min(100, round(($elapsedSec / $totalSlaSec) * 100, 1));

            return [
                'sla_horas' => $slaHoras,
                'semaforo' => $semaforo,
                'estado_sla' => $estadoSla,
                'cumplido' => $cumplido,
                'cerrado' => true,
                'tiempo_transcurrido_segundos' => $elapsedSec,
                'tiempo_restante_segundos' => $remainingSec,
                'tiempo_transcurrido_texto' => self::formatDuration($elapsedSec),
                'tiempo_restante_texto' => $cumplido
                    ? 'Resuelto con ' . self::formatDuration($remainingSec) . ' de margen'
                    : 'Excedido por ' . self::formatDuration(abs($remainingSec)),
                'porcentaje_consumido' => $porcentajeConsumido,
            ];
        }

        $elapsedSec = max(0, $nowTs - $createdTs);
        $remainingSec = $limitTs - $nowTs;
        $porcentajeConsumido = round(($elapsedSec / $totalSlaSec) * 100, 1);
        $porcentajeRestante = ($remainingSec / $totalSlaSec) * 100;
        $umbralAmarillo = (float) (self::config()['umbral_amarillo_porcentaje'] ?? 25);

        if ($remainingSec < 0) {
            $semaforo = 'rojo';
            $estadoSla = 'SLA Incumplido';
            $cumplido = false;
            $restanteTexto = 'Vencido hace ' . self::formatDuration(abs($remainingSec));
        } elseif ($porcentajeRestante <= $umbralAmarillo) {
            $semaforo = 'amarillo';
            $estadoSla = 'Próximo a vencer';
            $cumplido = null;
            $restanteTexto = 'Restan ' . self::formatDuration($remainingSec);
        } else {
            $semaforo = 'verde';
            $estadoSla = 'Dentro del tiempo';
            $cumplido = null;
            $restanteTexto = 'Restan ' . self::formatDuration($remainingSec);
        }

        return [
            'sla_horas' => $slaHoras,
            'semaforo' => $semaforo,
            'estado_sla' => $estadoSla,
            'cumplido' => $cumplido,
            'cerrado' => false,
            'tiempo_transcurrido_segundos' => $elapsedSec,
            'tiempo_restante_segundos' => $remainingSec,
            'tiempo_transcurrido_texto' => self::formatDuration($elapsedSec),
            'tiempo_restante_texto' => $restanteTexto,
            'porcentaje_consumido' => min(100, max(0, $porcentajeConsumido)),
        ];
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = "{$hours}h";
        }
        $parts[] = "{$minutes}m";

        return implode(' ', $parts);
    }
}
