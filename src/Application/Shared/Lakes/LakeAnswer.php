<?php

declare(strict_types=1);

namespace App\Application\Shared\Lakes;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\ServiceAnswer;
use App\Domain\Problem;
use App\Domain\Reply;

/** What the trips service answers about lakes: never their outlines and ways, which are of no use to an agent. */
final readonly class LakeAnswer
{
    private const array LAP_FIELDS = [
        'id', 'name', 'title', 'from', 'to', 'dayCount', 'activityIds', 'distanceMeters', 'durationSeconds',
        'elevationGainMeters', 'rideMeters', 'isFastest', 'notFastestBecause', 'isByHand', 'isOffSite',
    ];
    private const array SUM_FIELDS = [
        'count', 'distanceMeters', 'durationSeconds', 'fastestSeconds', 'elevationGainMeters', 'firstFrom', 'firstTo',
        'lastTo', 'rideMeters',
    ];

    public static function trips(): ServiceAnswer
    {
        $file = 'Correct the GPX file and send it as a new one: one or more tracks named shore, each a closed line '
            . 'with water inside, and if there is a way to suggest, tracks named way.';

        return new ServiceAnswer('trips', 'Look with list_lakes before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find the current ID: of a lake or a lap with list_lakes, of a ride with '
                . 'search (types: activity), of a file with browse_files, of a place to visit with list_spots.'],
            'NOT_READABLE' => ['invalid_input', 'Move the file into trips/lakes/ with move_file, then try again.'],
            'NO_GPX' => ['invalid_input', $file],
            'NO_SHORE' => ['invalid_input', $file],
            'NOT_CLOSED' => ['invalid_input', $file],
            'NO_ROUTE' => ['invalid_input', 'A ride without a recorded way cannot be a lap.'],
            'ALREADY_IN_LAP' => ['conflict', 'Look at the laps of the lake with list_lakes, and at leftOut: a lap that '
                . 'is there comes back with change_lap (isLap true).'],
            'UNAVAILABLE' => ['unavailable', 'Try again shortly.'],
        ], saysWhere: true);
    }

    /** The lake after a change, with its laps. */
    public static function changed(Reply|Problem $result, string $field): Reply|Problem
    {
        $lake = self::trips()->changed($result, $field, 'lake');

        return $lake instanceof Problem ? $lake : new Reply(['lake' => self::whole($lake)]);
    }

    /**
     * @param array<mixed> $lake
     * @return array<string, mixed>
     */
    public static function whole(array $lake): array
    {
        return self::short($lake) + [
            'laps' => self::laps($lake['laps'] ?? null),
            'leftOut' => self::laps($lake['leftOut'] ?? null),
        ];
    }

    /**
     * @param array<mixed> $lake
     * @return array<string, mixed>
     */
    public static function short(array $lake): array
    {
        $id = $lake['id'] ?? null;
        $spot = is_array($lake['spot'] ?? null) ? $lake['spot'] : [];

        return [
            ...Fields::only($lake, ['id', 'name', 'loopMeters', 'timeZone', 'text', 'hasPage']),
            'isOnSite' => is_array($lake['site'] ?? null),
            'spotId' => $spot['id'] ?? null,
            'adminPath' => is_string($id) ? '/lakes/' . rawurlencode($id) : null,
            'sums' => Fields::only(is_array($lake['sums'] ?? null) ? $lake['sums'] : [], self::SUM_FIELDS),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function laps(mixed $laps): array
    {
        return array_map(
            static fn(array $lap): array => Fields::only($lap, self::LAP_FIELDS),
            InventoryAnswer::rows($laps) ?? [],
        );
    }
}
