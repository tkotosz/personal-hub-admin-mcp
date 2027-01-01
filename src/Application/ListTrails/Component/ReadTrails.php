<?php

declare(strict_types=1);

namespace App\Application\ListTrails\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The trails out of all adventures, each with how far it is done; or the one asked for, whole. */
final readonly class ReadTrails
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListTrails', $input->data);
        if (($input->data['whole'] ?? null) === true) {
            $trail = PlanAnswer::trips()->one($result, 'trail');

            return $trail instanceof Problem ? $trail : new Reply(['trails' => null, 'trail' => self::whole($trail)]);
        }
        if ($result instanceof Problem) {
            return $result;
        }
        $adventures = InventoryAnswer::rows($result->data['adventures'] ?? null);
        if ($adventures === null) {
            return PlanAnswer::trips()->unavailable();
        }
        $trails = [];
        foreach ($adventures as $adventure) {
            if (is_array($adventure['trail'] ?? null)) {
                $trails[] = self::named($adventure) + Fields::only($adventure, ['from', 'to'])
                    + self::progress($adventure['trail']);
            }
        }

        return new Reply(['trails' => $trails, 'trail' => null]);
    }

    /**
     * @param array<mixed> $trail
     * @return array<string, mixed>
     */
    private static function whole(array $trail): array
    {
        $stages = InventoryAnswer::rows($trail['stages'] ?? null) ?? [];
        $done = array_filter($stages, static fn(array $stage): bool => ($stage['isDone'] ?? null) === true);

        return self::named($trail) + ['timeZone' => $trail['timeZone'] ?? null] + self::progress([
            ...$trail,
            'stageCount' => count($stages),
            'doneStageCount' => count($done),
        ]) + [
            'stages' => array_map(
                static fn(array $stage): array =>
                    Fields::only($stage, ['number', 'name', 'distanceMeters', 'climbMeters', 'isDone']),
                $stages,
            ),
            'planned' => array_map(
                static fn(array $trip): array => Fields::only($trip, ['tripId', 'name', 'from', 'to', 'stages']),
                InventoryAnswer::rows($trail['planned'] ?? null) ?? [],
            ),
        ];
    }

    /**
     * @param array<mixed> $trail
     * @return array<string, mixed>
     */
    private static function named(array $trail): array
    {
        $id = $trail['id'] ?? null;

        return [
            ...Fields::only($trail, ['id', 'name', 'state']),
            'adminPath' => is_string($id) ? '/trails/' . rawurlencode($id) : null,
        ];
    }

    /**
     * @param array<mixed> $trail
     * @return array<string, mixed>
     */
    private static function progress(array $trail): array
    {
        return Fields::only($trail, ['kind', 'distanceMeters', 'doneMeters', 'stageCount', 'doneStageCount']);
    }
}
