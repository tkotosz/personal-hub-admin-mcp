<?php

declare(strict_types=1);

namespace App\Application\FindRoute\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The routes the map knows by these words, each with the area it lies in. */
final readonly class SearchRoutes
{
    private const array ROUTE = [
        'mapId', 'name', 'ref', 'type', 'from', 'to', 'south', 'west', 'north', 'east',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $routes = SpotAnswer::explore()->read(
            $this->gateway->execute('FindRoute', $input->data),
            'mapRoutes',
            'routes',
        );

        return $routes instanceof Problem ? $routes : new Reply(['routes' => array_map(
            static fn(array $route): array => Fields::only($route, self::ROUTE),
            InventoryAnswer::rows($routes) ?? [],
        )]);
    }
}
