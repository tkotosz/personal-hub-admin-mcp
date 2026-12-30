<?php

declare(strict_types=1);

namespace App\Application\FindOnMap\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The places the map knows by these words, each with the spot it is saved as already. */
final readonly class SearchMap
{
    private const array PLACE = [
        'mapId', 'name', 'fullName', 'type', 'latitude', 'longitude', 'countryCode',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $places = SpotAnswer::explore()->read(
            $this->gateway->execute('FindOnMap', $input->data),
            'mapPlaces',
            'places',
        );

        return $places instanceof Problem ? $places : new Reply(['places' => array_map(
            self::place(...),
            InventoryAnswer::rows($places) ?? [],
        )]);
    }

    /**
     * @param array<mixed> $place
     * @return array<string, mixed>
     */
    private static function place(array $place): array
    {
        $spot = $place['savedAs'] ?? null;

        return [
            ...Fields::only($place, self::PLACE),
            'savedAs' => is_array($spot) ? SpotAnswer::named($spot) : null,
        ];
    }
}
