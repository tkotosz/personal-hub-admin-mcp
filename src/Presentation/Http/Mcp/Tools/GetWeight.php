<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetWeight\Component\CheckPeriod;
use App\Application\GetWeight\GetWeight as GetWeightUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetWeight implements Tool
{
    public function name(): string
    {
        return 'get_weight';
    }

    public function description(): string
    {
        return 'The owner\'s weight and body composition, from the scale through Garmin: the latest weigh-in and the '
            . 'course by day, week (from Monday) or month, the oldest first; one without a weigh-in is left out. Say '
            . 'from when unless the whole history is wanted. A single day swings by a kilogram or more, so compare '
            . 'averages of weeks, not days. Body fat, water and muscle are the scale\'s estimates. syncProblem says '
            . 'why newer weigh-ins may be missing.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'by' => InventorySchema::oneOf(CheckPeriod::PERIODS) + ['default' => 'WEEK'],
                'from' => PhotoSchema::moment('Weighed then or later: a day (it starts at midnight UTC) or a moment.'),
                'to' => PhotoSchema::moment('Weighed before then: for a whole day give the next one.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = ['type' => ['number', 'null']];

        return InventorySchema::record([
            'latest' => ['anyOf' => [InventorySchema::record([
                'measuredAt' => $text,
                'day' => $text,
                'weightKilograms' => $number,
                'bmi' => $number,
                'bodyFatPercent' => $number,
                'bodyWaterPercent' => $number,
                'muscleMassKilograms' => $number,
                'boneMassKilograms' => $number,
            ]), ['type' => 'null']]],
            'weighIns' => ['type' => 'integer', 'description' => 'How many there are in the time asked for.'],
            'by' => InventorySchema::oneOf(CheckPeriod::PERIODS),
            'trend' => InventorySchema::listOf(InventorySchema::record([
                'startsOn' => $text,
                'count' => InventorySchema::numberOrNull(),
                'averageKilograms' => $number,
                'lowestKilograms' => $number,
                'highestKilograms' => $number,
                'bodyFatPercent' => $number,
                'muscleMassKilograms' => $number,
            ])),
            'readFromGarminAt' => $text,
            'syncProblem' => ['anyOf' => [
                InventorySchema::record(['message' => $text, 'whatToDo' => $text]),
                ['type' => 'null'],
            ]],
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
        return 'GetWeight';
    }

    public function useCase(): string
    {
        return GetWeightUseCase::class;
    }
}
