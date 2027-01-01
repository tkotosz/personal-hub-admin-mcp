<?php

declare(strict_types=1);

namespace App\Application\ListLakes\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The lake to read whole; without one, all of them in short. */
final readonly class CheckLake
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, ['lakeId' => PlanInput::id()]);

        return $given instanceof Problem ? $given : new Input([
            'id' => $given['lakeId'] ?? '',
            'whole' => isset($given['lakeId']),
        ]);
    }
}
