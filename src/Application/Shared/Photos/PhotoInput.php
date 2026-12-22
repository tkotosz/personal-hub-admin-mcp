<?php

declare(strict_types=1);

namespace App\Application\Shared\Photos;

use App\Application\Shared\LocalDate;
use App\Domain\Problem;
use DateTimeZone;
use Safe\DateTimeImmutable;

use function Safe\preg_match;

/** What the photo tools are given, checked before anything is sent to the photos service. */
final readonly class PhotoInput
{
    public const array KINDS = ['PHOTO', 'VIDEO'];
    /** A day (its start in UTC), or a moment with its offset. */
    public const string MOMENT_PATTERN =
        '^[0-9]{4}-[0-9]{2}-[0-9]{2}(T([01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]([.][0-9]{1,6})?'
        . '(Z|[+-]([01][0-9]|2[0-3]):[0-5][0-9]))?$';
    public const int MAX_TEXT = 200;
    public const int MAX_PAGE = 50;
    public const int MAX_METERS = 1_000_000;

    /** As the hub writes moments: UTC with milliseconds. */
    public static function moment(mixed $value, string $name): string|Problem
    {
        if (
            !is_string($value) || preg_match('~' . self::MOMENT_PATTERN . '~D', $value) !== 1
            || !LocalDate::valid(substr($value, 0, 10))
        ) {
            return new Problem(
                'invalid_input',
                "$name must be a day (2026-07-18) or a moment with its offset (2026-07-18T09:30:00Z).",
            );
        }
        $utc = new DateTimeZone('UTC');

        return new DateTimeImmutable($value, $utc)->setTimezone($utc)->format('Y-m-d\TH:i:s.v\Z');
    }

    /** @return array{latitude: int|float, longitude: int|float, meters: int|float}|Problem */
    public static function near(mixed $value, string $name): array|Problem
    {
        $near = is_array($value) ? $value : [];
        $latitude = self::number($near['latitude'] ?? null, -90, 90);
        $longitude = self::number($near['longitude'] ?? null, -180, 180);
        $meters = self::number($near['meters'] ?? 1000, 1, self::MAX_METERS);

        return $latitude === null || $longitude === null || $meters === null
            ? new Problem('invalid_input', "$name needs a latitude (-90 to 90) and a longitude (-180 to 180), and "
                . 'meters, if given, between 1 and ' . self::MAX_METERS . '.')
            : ['latitude' => $latitude, 'longitude' => $longitude, 'meters' => $meters];
    }

    private static function number(mixed $value, int $least, int $most): int|float|null
    {
        return (is_int($value) || is_float($value)) && $value >= $least && $value <= $most ? $value : null;
    }
}
