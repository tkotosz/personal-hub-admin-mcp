<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListTrails\ListTrails as ListTrailsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListTrails implements Tool
{
    public function name(): string
    {
        return 'list_trails';
    }

    public function description(): string
    {
        return 'The owner\'s trails: long ways they do stage by stage, in many outings. Without trailId all of them '
            . 'in short, with how far each is done; with it that one whole: its stages in their order, and the '
            . 'trips planned on it that are not over yet. Use it before plan_trip for an outing on a trail: its '
            . 'trailId is the id of the trail, and its stages are the numbers of these stages. A number is the one '
            . 'the stage has on the trail, not its place in the list. isDone: most of the stage (80% or more) was '
            . 'done. To see what is planned on it, give a tripId to read_trip_plan. Repeat doneMeters, never add '
            . 'stages up. What is done on a trip planned on a trail becomes part of it by itself; everything else '
            . 'about trails is done by the owner in Admin. A marked route that is not one of the owner\'s trails is '
            . 'found with find_route.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'trailId' => InventorySchema::text('To read one whole.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = InventorySchema::numberOrNull();
        $meters = SpotSchema::numberOrNull();
        $name = [
            'id' => $text,
            'name' => $text,
            'state' => $text + ['description' => 'PLANNED: nothing of it is done yet. ONGOING or FINISHED.'],
            'adminPath' => $text,
        ];
        $progress = [
            'kind' => $text + ['description' => 'ON_FOOT or BY_BIKE.'],
            'distanceMeters' => $meters,
            'doneMeters' => $meters,
            'stageCount' => $number,
            'doneStageCount' => $number,
        ];

        return InventorySchema::record([
            'trails' => InventorySchema::orNull(InventorySchema::listOf(InventorySchema::record($name + [
                'from' => $text + ['description' => 'The day of its first outing.'],
                'to' => $text + ['description' => 'The day of its latest outing.'],
            ] + $progress))),
            'trail' => InventorySchema::orNull(InventorySchema::record($name + ['timeZone' => $text] + $progress + [
                'stages' => InventorySchema::listOf(InventorySchema::record([
                    'number' => $number,
                    'name' => $text,
                    'distanceMeters' => $meters,
                    'climbMeters' => $number,
                    'isDone' => ['type' => ['boolean', 'null']],
                ])),
                'planned' => InventorySchema::listOf(InventorySchema::record([
                    'tripId' => $text,
                    'name' => $text,
                    'from' => $text,
                    'to' => $text,
                    'stages' => InventorySchema::listOf(['type' => 'integer']),
                ])),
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
        return 'ListTrails';
    }

    public function useCase(): string
    {
        return ListTrailsUseCase::class;
    }
}
