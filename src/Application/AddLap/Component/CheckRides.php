<?php

declare(strict_types=1);

namespace App\Application\AddLap\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Lakes\LakeInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The lake, and the rides around it in their order. */
final readonly class CheckRides
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'lakeId' => PlanInput::id(),
            'activityIds' => FoodInput::listOf(PlanInput::id(), 1, LakeInput::MAX_RIDES),
        ], ['lakeId', 'activityIds']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
