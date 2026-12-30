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
    ];

    public const array SPOT = [
        'id' => 'spot/1', 'name' => 'Heron Falls', 'kind' => 'WATERFALL', 'latitude' => 12.5, 'longitude' => -34.25,
        'mapId' => 'way/900001', 'countryCode' => 'XA', 'countryName' => 'Norland', 'note' => 'Swim below the falls.',
        'been' => false, 'references' => [self::REFERENCE], 'savedAt' => '2027-01-04T18:00:00Z',
    ];

    /** The same as a tool gives it. */
    public const array SHOWN = self::SPOT + ['adminPath' => '/places?place=spot%2F1'];

    private const array REFERENCE = [
        'id' => 'reference-1', 'url' => 'https://video.example/watch?v=heron01', 'title' => 'Five hidden waterfalls',
        'site' => 'video.example', 'addedAt' => '2027-01-04T18:00:00Z',
    ];

    /** @return array<string, mixed> a spot with more than the tools ask for */
    public static function spot(): array
    {
        return ['references' => [self::REFERENCE + ['clicks' => 3]], 'color' => 'blue'] + self::SPOT;
    }
}
