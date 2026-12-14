<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DateTimeZone;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Model\BSONArray;
use MongoDB\Model\BSONDocument;

abstract class BaseModel
{
    public static function toObjectId(string|ObjectId $id): ?ObjectId
    {
        if ($id instanceof ObjectId) {
            return $id;
        }
        if (!preg_match('/^[a-f\d]{24}$/i', $id)) {
            return null;
        }
        return new ObjectId($id);
    }

    public static function nowUtc(): UTCDateTime
    {
        return new UTCDateTime((int) (microtime(true) * 1000));
    }

    public static function toUtcDateTime(DateTimeImmutable $date): UTCDateTime
    {
        return new UTCDateTime($date->getTimestamp() * 1000);
    }

    public static function utcToIso(?UTCDateTime $utc): ?string
    {
        if ($utc === null) {
            return null;
        }
        $tz = new DateTimeZone(date_default_timezone_get());
        return $utc->toDateTime()->setTimezone($tz)->format('c');
    }

    public static function utcToFormatted(?UTCDateTime $utc, string $format = 'Y-m-d H:i:s'): ?string
    {
        if ($utc === null) {
            return null;
        }
        $tz = new DateTimeZone(date_default_timezone_get());
        return $utc->toDateTime()->setTimezone($tz)->format($format);
    }

    public static function normalizeDocument(mixed $value): mixed
    {
        if ($value instanceof ObjectId) {
            return (string) $value;
        }
        if ($value instanceof UTCDateTime) {
            return self::utcToIso($value);
        }
        if ($value instanceof BSONDocument || $value instanceof BSONArray) {
            $value = $value->getArrayCopy();
        }
        if (is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                $key = $k === '_id' ? 'id' : $k;
                $result[$key] = self::normalizeDocument($v);
            }
            return $result;
        }
        return $value;
    }
}
