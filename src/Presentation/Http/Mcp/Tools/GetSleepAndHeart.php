<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetSleepAndHeart\Component\CheckDays;
use App\Application\GetSleepAndHeart\GetSleepAndHeart as GetSleepAndHeartUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetSleepAndHeart implements Tool
{
    public function name(): string
    {
        return 'get_sleep_and_heart';
    }

    public function description(): string
    {
        return 'The owner\'s sleep, resting heart rate and heart rate variability (HRV), from the watch through '
            . 'Garmin: the latest night and day, and the course of both by day, week (from Monday) or month, the '
            . 'oldest first; one without data is left out. Say from when unless the whole history is wanted. A '
            . 'night belongs to the day of waking up. Sleep is in minutes, naps apart; heart rates in beats a '
            . 'minute; HRV in milliseconds, measured asleep. The latest day may be today, still going on; the '
            . 'course of the heart leaves today out. Sleep stages and the score are the watch\'s estimates. '
            . 'syncProblem says why newer days may be missing.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'by' => InventorySchema::oneOf(CheckDays::PERIODS) + ['default' => 'WEEK'],
                'from' => InventorySchema::day('That day or later.'),
                'to' => InventorySchema::day('Before that day: to have a day in it, give the next one.'),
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
        $stages = [
            'deepMinutes' => $whole, 'lightMinutes' => $whole, 'remMinutes' => $whole, 'awakeMinutes' => $whole,
        ];

        return InventorySchema::record([
            'latestNight' => self::orNull([
                'day' => $text,
                'bedtime' => $text,
                'wakeTime' => $text,
                'asleepMinutes' => $whole,
                'napMinutes' => $whole,
                ...$stages,
                'score' => $whole,
                'averageHeartRate' => $whole,
            ]),
            'nights' => ['type' => 'integer', 'description' => 'How many there are in the days asked for.'],
            'latestHeartDay' => self::orNull([
                'day' => $text,
                'resting' => $whole,
                'lowest' => $whole,
                'highest' => $whole,
                'hrv' => self::orNull([
                    'lastNight' => $whole,
                    'weekly' => $whole,
                    'usualFrom' => $whole,
                    'usualTo' => $whole,
                    'status' => $text,
                ]),
            ]),
            'heartDays' => ['type' => 'integer', 'description' => 'How many there are in the days asked for.'],
            'by' => InventorySchema::oneOf(CheckDays::PERIODS),
            'sleepTrend' => InventorySchema::listOf(InventorySchema::record([
                'startsOn' => $text,
                'count' => $whole,
                'averageMinutes' => $whole,
                'shortestMinutes' => $whole,
                'longestMinutes' => $whole,
                ...$stages,
                'score' => $number,
                'averageHeartRate' => $number,
            ])),
            'heartTrend' => InventorySchema::listOf(InventorySchema::record([
                'startsOn' => $text,
                'count' => $whole,
                'averageResting' => $number,
                'lowestResting' => $whole,
                'highestResting' => $whole,
                'averageHrv' => $number,
            ])),
            'readFromGarminAt' => $text,
            'syncProblem' => self::orNull(['message' => $text, 'whatToDo' => $text]),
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
        return 'GetSleepAndHeart';
    }

    public function useCase(): string
    {
        return GetSleepAndHeartUseCase::class;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, mixed>
     */
    private static function orNull(array $fields): array
    {
        return ['anyOf' => [InventorySchema::record($fields), ['type' => 'null']]];
    }
}
