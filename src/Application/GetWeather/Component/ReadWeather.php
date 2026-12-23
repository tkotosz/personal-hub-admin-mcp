<?php

declare(strict_types=1);

namespace App\Application\GetWeather\Component;

use App\Application\Shared\Fields;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The kept forecast of the place, its wind in km/h as the owner speaks of it. */
final readonly class ReadWeather
{
    private const array HOUR = [
        'startsAt', 'temperatureCelsius', 'sky', 'precipitationChancePercent', 'precipitationMillimeters',
    ];
    private const array DAY = [
        'day', 'highCelsius', 'lowCelsius', 'sky', 'precipitationChancePercent', 'precipitationMillimeters',
        'uvIndex', 'sunriseAt', 'sunsetAt',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('GetWeather', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $weather = $answer->data['weather'] ?? null;
        $places = $answer->data['weatherPlaces'] ?? null;
        if (!is_array($places)) {
            return new Problem('unavailable', 'The weather service gave no usable answer. Try again shortly.');
        }
        $names = array_values(array_filter(array_column($places, 'name'), is_string(...)));
        if (!is_array($weather)) {
            return new Problem('not_found', $names === []
                ? 'The owner follows no place yet: they add one on the Weather page of the hub (/weather).'
                : 'The owner does not follow this place, only: ' . implode(', ', $names) . '.');
        }
        $current = $weather['current'] ?? null;

        return new Reply([
            'place' => Fields::only($weather, ['name', 'region', 'timeZone']),
            'places' => $names,
            'updatedAt' => $weather['updatedAt'] ?? null,
            'isOlder' => ($weather['failing'] ?? false) === true,
            'now' => is_array($current)
                ? Fields::only($current, ['at', 'temperatureCelsius', 'feelsLikeCelsius', 'sky']) + self::wind($current)
                : null,
            'hours' => array_map(
                static fn (array $hour): array => Fields::only($hour, self::HOUR) + self::wind($hour),
                self::rows($weather['hours'] ?? null),
            ),
            'days' => array_map(
                static fn (array $day): array => Fields::only($day, self::DAY)
                    + ['gustsKmh' => self::kmh($day['gustsMetersPerSecond'] ?? null)],
                self::rows($weather['days'] ?? null),
            ),
        ]);
    }

    /** @return list<array<mixed>> */
    private static function rows(mixed $rows): array
    {
        return is_array($rows) ? array_values(array_filter($rows, is_array(...))) : [];
    }

    /**
     * @param array<mixed> $weather
     * @return array<string, mixed>
     */
    private static function wind(array $weather): array
    {
        $wind = is_array($weather['wind'] ?? null) ? $weather['wind'] : [];

        return [
            'windKmh' => self::kmh($wind['metersPerSecond'] ?? null),
            'gustsKmh' => self::kmh($wind['gustsMetersPerSecond'] ?? null),
            'windFromDegrees' => $wind['directionDegrees'] ?? null,
        ];
    }

    private static function kmh(mixed $metersPerSecond): ?int
    {
        return is_int($metersPerSecond) || is_float($metersPerSecond) ? (int) round($metersPerSecond * 3.6) : null;
    }
}
