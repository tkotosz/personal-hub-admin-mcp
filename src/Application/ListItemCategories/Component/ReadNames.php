<?php

declare(strict_types=1);

namespace App\Application\ListItemCategories\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The categories and the locations, each with how many items it has. */
final readonly class ReadNames
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('ListItemCategories', []);
        $categories = InventoryAnswer::listed($answer, 'itemCategories');
        if ($categories instanceof Problem) {
            return $categories;
        }
        $locations = InventoryAnswer::listed($answer, 'itemLocations');

        return $locations instanceof Problem ? $locations : new Reply([
            'categories' => array_map(static fn(array $category): array => InventoryRows::fields(
                $category,
                ['id', 'name', 'itemCount', 'inUseCount'],
            ), $categories),
            'locations' => array_map(static fn(array $location): array => InventoryRows::fields(
                $location,
                ['name', 'itemCount'],
            ), $locations),
        ]);
    }
}
