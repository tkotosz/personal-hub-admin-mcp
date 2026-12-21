<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ActivityStatistics\ActivityStatistics as ActivityStatisticsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ActivityStatistics implements Tool
{
    public function name(): string
    {
        return 'activity_statistics';
    }
    public function description(): string
    {
        return 'Get activity totals grouped by period or sport; distances and climbing are meters, '
            . 'durations are seconds, and periods use UTC.';
    }
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'groupBy' => ['type' => 'string', 'enum' => ['YEAR', 'MONTH', 'WEEK', 'SPORT', 'ALL']],
                'from' => ['type' => 'string', 'format' => 'date-time'],
                'to' => ['type' => 'string', 'format' => 'date-time'],
                'sport' => ['type' => 'string'],
            ],
            'required' => ['groupBy'],
            'additionalProperties' => false,
        ];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'filters' => [
                'type' => 'object',
                'properties' => [
                    'groupBy' => ['type' => 'string', 'enum' => ['YEAR', 'MONTH', 'WEEK', 'SPORT', 'ALL']],
                    'from' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                    'to' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                    'sport' => ['type' => ['string', 'null']],
                ],
                'required' => ['groupBy', 'from', 'to', 'sport'],
                'additionalProperties' => false,
            ],
            'units' => [
                'type' => 'object',
                'properties' => [
                    'distance' => ['const' => 'meters'],
                    'duration' => ['const' => 'seconds'],
                    'elevationGain' => ['const' => 'meters'],
                    'periodTimeZone' => ['const' => 'UTC'],
                ],
                'required' => ['distance', 'duration', 'elevationGain', 'periodTimeZone'],
                'additionalProperties' => false,
            ],
            'activityTotals' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'key' => ['type' => 'string'],
                        'count' => ['type' => 'integer'],
                        'distanceMeters' => ['type' => 'number'],
                        'durationSeconds' => ['type' => 'integer'],
                        'elevationGainMeters' => ['type' => 'number'],
                    ],
                    'required' => ['key', 'count', 'distanceMeters', 'durationSeconds', 'elevationGainMeters'],
                    'additionalProperties' => false,
                ],
            ],
        ], 'required' => ['filters', 'units', 'activityTotals'], 'additionalProperties' => false];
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
        return 'ActivityStatistics';
    }

    public function useCase(): string
    {
        return ActivityStatisticsUseCase::class;
    }
}
