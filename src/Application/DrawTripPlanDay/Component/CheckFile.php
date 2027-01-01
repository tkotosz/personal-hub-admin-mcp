<?php

declare(strict_types=1);

namespace App\Application\DrawTripPlanDay\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The day, or one of its versions, and the file its way is in. */
final readonly class CheckFile
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'dayNumber' => PlanInput::dayNumber(),
            'versionIndex' => PlanInput::counted(),
            'fileId' => PlanInput::id(),
        ], ['tripId', 'dayNumber', 'fileId']);

        return $given instanceof Problem ? $given : new Input(['input' => [
            'tripId' => $given['tripId'],
            'number' => $given['dayNumber'],
            'version' => $given['versionIndex'] ?? null,
            'fileId' => $given['fileId'],
        ]]);
    }
}
