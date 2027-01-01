<?php

declare(strict_types=1);

namespace App\Application\ListTrails\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The trail to read whole; without one, all of them in short. */
final readonly class CheckTrail
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, ['trailId' => PlanInput::id()]);

        return $given instanceof Problem ? $given : new Input([
            'id' => $given['trailId'] ?? '',
            'whole' => isset($given['trailId']),
        ]);
    }
}
