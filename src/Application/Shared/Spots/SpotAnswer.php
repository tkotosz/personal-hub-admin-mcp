<?php

declare(strict_types=1);

namespace App\Application\Shared\Spots;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\ServiceAnswer;

/** What the explore service says of the ideas: the places and routes the owner wants to go to. */
final readonly class SpotAnswer
{
    private const array FIELDS = [
        'id', 'name', 'kind', 'latitude', 'longitude', 'mapId', 'countryCode', 'countryName', 'note', 'been',
        'isStarred',
    ];
    private const array REFERENCE = ['id', 'url', 'title', 'site', 'addedAt'];

    public static function explore(): ServiceAnswer
    {
        return new ServiceAnswer('explore', 'Look for it with list_spots (all: true) before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find its current ID with list_spots (all: true).'],
            'UNAVAILABLE' => ['unavailable', 'Try again later; never give a position from memory instead.'],
        ]);
    }

    /**
     * A spot in full, with where the owner sees it. Of its route only how long it is and how sure: the line
     * itself is long, and of no use to an agent.
     *
     * @param array<mixed> $spot
     * @return array<string, mixed>
     */
    public static function spot(array $spot): array
    {
        $route = $spot['route'] ?? null;

        return [
            ...Fields::only($spot, self::FIELDS),
            'references' => array_map(
                static fn(array $reference): array => Fields::only($reference, self::REFERENCE),
                InventoryAnswer::rows($spot['references'] ?? null) ?? [],
            ),
            'route' => is_array($route) ? Fields::only($route, ['isExact', 'meters']) : null,
            'savedAt' => $spot['savedAt'] ?? null,
            'adminPath' => self::adminPath($spot),
        ];
    }

    /**
     * Which spot it is, and whether the owner was there.
     *
     * @param array<mixed> $spot
     * @return array<string, mixed>
     */
    public static function named(array $spot): array
    {
        return [...Fields::only($spot, ['id', 'name', 'been']), 'adminPath' => self::adminPath($spot)];
    }

    /** @param array<mixed> $spot */
    private static function adminPath(array $spot): ?string
    {
        $id = $spot['id'] ?? null;

        return is_string($id) ? '/adventures/ideas?place=' . rawurlencode($id) : null;
    }
}
