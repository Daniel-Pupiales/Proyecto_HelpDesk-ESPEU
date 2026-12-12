<?php

declare(strict_types=1);

namespace App\Helpers;

class Validator
{
    public static function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            Response::error('El cuerpo de la petición debe ser un JSON válido.', 400);
        }

        return $decoded;
    }

    public static function sanitizeString(mixed $value): string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return '';
        }
        return trim((string) $value);
    }

    public static function requireFields(array $data, array $required): array
    {
        $errors = [];
        foreach ($required as $field => $label) {
            $val = $data[$field] ?? null;
            if ($val === null || (is_string($val) && trim($val) === '')) {
                $errors[$field] = "El campo '{$label}' es obligatorio.";
            }
        }
        return $errors;
    }

    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function inEnum(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }
}
