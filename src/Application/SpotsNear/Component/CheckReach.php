<?php

declare(strict_types=1);

namespace App\Application\SpotsNear\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The spot, and how far from it others are still near. */
final readonly class CheckReach
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'spotId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'withinMeters' => FoodInput::number(SpotInput::MAX_WITHIN_METERS),
        ], ['spotId']);

        return $given instanceof Problem ? $given : new Input([
            'id' => $given['spotId'],
            'withinMeters' => $given['withinMeters'] ?? SpotInput::WITHIN_METERS,
        ]);
    }
}
