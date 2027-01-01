<?php

declare(strict_types=1);

namespace App\Application\ChooseTripPlanVersion\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The day, and the place of the version it should go by. */
final readonly class CheckVersion
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'dayNumber' => PlanInput::dayNumber(),
            'versionIndex' => PlanInput::counted(),
        ], ['tripId', 'dayNumber', 'versionIndex']);

        return $given instanceof Problem ? $given : new Input([
            'tripId' => $given['tripId'],
            'number' => $given['dayNumber'],
            'version' => $given['versionIndex'],
        ]);
    }
}
