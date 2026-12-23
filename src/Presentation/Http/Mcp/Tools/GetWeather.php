<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetWeather\Component\CheckPlace;
use App\Application\GetWeather\GetWeather as GetWeatherUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetWeather implements Tool
{
    public function name(): string
    {
        return 'get_weather';
    }

    public function description(): string
    {
        return 'The weather now and its forecast at a place the owner follows: the coming hours and a week of days, '
            . 'from Open-Meteo. Without a place it is their first one, usually where they are; places lists all of '
            . 'them. Hours start at UTC moments: say them in the place\'s timeZone; days are the place\'s own. Wind '
            . 'and gusts are in km/h, windFromDegrees is where the wind comes from (0 north, 90 east), precipitation '
            . 'is rain or snow in millimeters of water. isOlder means no newer forecast could be had since updatedAt. '
            . 'It knows no other places and no past weather.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'place' => InventorySchema::text('The name of a followed place.', CheckPlace::LONGEST_NAME),
                'hours' => InventorySchema::between(1, CheckPlace::MOST_HOURS) + ['default' => CheckPlace::HOURS],
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $whole = InventorySchema::numberOrNull();
        $number = ['type' => ['number', 'null']];
        $wind = ['windKmh' => $whole, 'gustsKmh' => $whole, 'windFromDegrees' => $whole];

        return InventorySchema::record([
            'place' => InventorySchema::record(['name' => $text, 'region' => $text, 'timeZone' => $text]),
            'places' => InventorySchema::listOf(['type' => 'string']),
            'updatedAt' => $text,
            'isOlder' => ['type' => 'boolean'],
            'now' => ['anyOf' => [InventorySchema::record([
                'at' => $text,
                'temperatureCelsius' => $number,
                'feelsLikeCelsius' => $number,
                'sky' => $text,
                ...$wind,
            ]), ['type' => 'null']]],
            'hours' => InventorySchema::listOf(InventorySchema::record([
                'startsAt' => $text,
                'temperatureCelsius' => $number,
                'sky' => $text,
                'precipitationChancePercent' => $whole,
                'precipitationMillimeters' => $number,
                ...$wind,
            ])),
            'days' => InventorySchema::listOf(InventorySchema::record([
                'day' => $text,
                'highCelsius' => $number,
                'lowCelsius' => $number,
                'sky' => $text,
                'precipitationChancePercent' => $whole,
                'precipitationMillimeters' => $number,
                'uvIndex' => $number,
                'sunriseAt' => $text,
                'sunsetAt' => $text,
                'gustsKmh' => $whole,
            ])),
        ]);
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'GetWeather';
    }

    public function useCase(): string
    {
        return GetWeatherUseCase::class;
    }
}
