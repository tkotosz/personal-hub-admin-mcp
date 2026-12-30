<?php

declare(strict_types=1);

namespace App\Application\FindRoute\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What the route is called, and the points it is looked for around and between. */
final readonly class CheckSearch
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'query' => InventoryInput::text(SpotInput::MAX_QUERY),
            'near' => FoodInput::listOf(SpotInput::point(...), 1, SpotInput::MAX_NEAR),
        ], ['query', 'near']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
