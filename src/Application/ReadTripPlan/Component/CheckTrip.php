<?php

declare(strict_types=1);

namespace App\Application\ReadTripPlan\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The trip, and the day to read whole; without one, its plan with the days in short. */
final readonly class CheckTrip
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'dayNumber' => PlanInput::dayNumber(),
        ], ['tripId']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
