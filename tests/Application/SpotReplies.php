<?php

declare(strict_types=1);

namespace App\Tests\Application;

/** What the explore service answers in the tests: invented places. */
final class SpotReplies
{
    /** The request in words, as its operation, its field and the record or list it answers with. */
    public const array REQUESTS = [
        'look on the map' => ['FindOnMap', 'mapPlaces', 'places'],
        'save the spot' => ['SaveSpot', 'saveSpot', 'similar'],
        'change the spot' => ['UpdateSpot', 'changeSpot', 'spot'],
        'merge the spots' => ['MergeSpots', 'mergeSpots', 'spot'],
        'look for routes' => ['FindRoute', 'mapRoutes', 'routes'],
        'set the route' => ['SetSpotRoute', 'setSpotRoute', 'spot'],
    ];

    public const array SPOT = [
        'id' => 'spot/1', 'name' => 'Heron Falls', 'kind' => 'WATERFALL', 'latitude' => 12.5, 'longitude' => -34.25,
        'mapId' => 'way/900001', 'countryCode' => 'XA', 'countryName' => 'Norland', 'note' => 'Swim below the falls.',
        'been' => false, 'isStarred' => true, 'references' => [self::REFERENCE], 'route' => null,
        'savedAt' => '2027-01-04T18:00:00Z',
    ];

    /** The same as a tool gives it. */
    public const array SHOWN = self::SPOT + ['adminPath' => '/adventures/ideas?place=spot%2F1'];

    /** A way to go, with a line that is not exact. */
    public const array RIDE = [
        'id' => 'spot/2', 'name' => 'Heron River ride', 'kind' => 'ROUTE', 'latitude' => 12.25, 'longitude' => -34.5,
        'mapId' => null, 'countryCode' => 'XA', 'countryName' => 'Norland', 'note' => null, 'been' => false,
        'isStarred' => false, 'references' => [], 'route' => ['isExact' => false, 'meters' => 48250.5],
        'savedAt' => '2027-01-05T18:00:00Z',
    ];

    public const array RIDE_SHOWN = self::RIDE + ['adminPath' => '/adventures/ideas?place=spot%2F2'];

    private const array REFERENCE = [
        'id' => 'reference-1', 'url' => 'https://video.example/watch?v=heron01', 'title' => 'Five hidden waterfalls',
        'site' => 'video.example', 'addedAt' => '2027-01-04T18:00:00Z',
    ];

    /** @return array<string, mixed> a spot with more than the tools ask for */
    public static function spot(): array
    {
        return ['references' => [self::REFERENCE + ['clicks' => 3]], 'color' => 'blue'] + self::SPOT;
    }

    /** @return array<string, mixed> a ride with its line, which no tool asks for */
    public static function ride(): array
    {
        return ['route' => self::RIDE['route'] + ['lines' => ['_p~iF~ps|U']], 'color' => 'blue'] + self::RIDE;
    }
}
