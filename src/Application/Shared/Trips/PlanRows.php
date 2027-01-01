<?php

declare(strict_types=1);

namespace App\Application\Shared\Trips;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;

/** The trips service's records as the tools give them: what is not known is left out, as most of a plan is. */
final readonly class PlanRows
{
    /**
     * A record as it is given back: without what is null, in it and in all records in it, and a file by its ID. A
     * way's line is long and of no use to an agent, so it is left out as well.
     *
     * @param array<mixed> $row
     * @return ($row is array<string, mixed> ? array<string, mixed> : array<mixed>)
     */
    public static function known(array $row): array
    {
        $known = [];
        foreach ($row as $name => $value) {
            if ($name === 'file' && is_array($value)) {
                $known['fileId'] = $value['id'] ?? null;
            } elseif ($value !== null && $name !== 'line') {
                $known[$name] = is_array($value) ? self::known($value) : $value;
            }
        }

        return $known;
    }

    /**
     * @param array<mixed> $trip
     * @return array<string, mixed> which trip it is
     */
    public static function trip(array $trip): array
    {
        return [...Fields::only($trip, ['id', 'name', 'from', 'to']), 'adminPath' => self::adminPath($trip)];
    }

    /**
     * @param array<mixed> $trip
     * @return array<string, mixed> the trip with how far it goes
     */
    public static function measured(array $trip): array
    {
        return self::trip($trip) + Fields::only($trip, ['state', 'rideDayCount', 'distanceMeters', 'climbMeters']);
    }

    /**
     * The plan of the trip as a whole, the ideas by their IDs only: one that was removed would else take the whole
     * answer with it.
     *
     * @param array<mixed> $head
     * @return array<mixed>
     */
    public static function head(array $head): array
    {
        return self::known([
            ...$head,
            'ideas' => null,
            'ideaIds' => array_column(InventoryAnswer::rows($head['ideas'] ?? null) ?? [], 'id'),
        ]);
    }

    /**
     * The days of a trip in the list of them.
     *
     * @param array<mixed> $plan
     * @return list<array<string, mixed>>
     */
    public static function days(array $plan): array
    {
        $trip = is_array($plan['trip'] ?? null) ? $plan['trip'] : [];

        return array_map(
            static fn(array $day): array => self::day($trip, $day),
            InventoryAnswer::rows($plan['days'] ?? null) ?? [],
        );
    }

    /**
     * @param array<mixed> $trip
     * @param array<mixed> $day
     * @return array<string, mixed> a day in short
     */
    private static function day(array $trip, array $day): array
    {
        $number = $day['number'] ?? null;
        $night = is_array($day['night'] ?? null) ? $day['night'] : [];

        return self::known([
            'number' => $number,
            'date' => $day['day'] ?? null,
            ...Fields::only($day, ['version', 'kind', 'title', 'brief', 'label']),
            ...self::measures($day),
            'night' => $night['name'] ?? null,
            'isNightBooked' => $night['isBooked'] ?? null,
            'open' => $day['open'] ?? null,
            'versions' => array_map(
                static fn(array $version): array => ['name' => $version['name'] ?? null] + self::measures($version),
                InventoryAnswer::rows($day['versions'] ?? null) ?? [],
            ),
            'chosen' => $day['chosen'] ?? null,
            'adminPath' => is_int($number) ? self::adminPath($trip, "/day/$number") : null,
        ]);
    }

    /**
     * @param array<mixed> $way a day, or one of its versions
     * @return array<string, mixed>
     */
    private static function measures(array $way): array
    {
        return Fields::only(is_array($way['route'] ?? null) ? $way['route'] : [], ['distanceMeters', 'climbMeters']);
    }

    /** @param array<mixed> $trip */
    private static function adminPath(array $trip, string $page = ''): ?string
    {
        $id = $trip['id'] ?? null;

        return is_string($id) ? '/trips/' . rawurlencode($id) . $page : null;
    }
}
