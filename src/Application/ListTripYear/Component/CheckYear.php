<?php

declare(strict_types=1);

namespace App\Application\ListTripYear\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckYear
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'year' => InventoryInput::between(PlanInput::FIRST_YEAR, PlanInput::LAST_YEAR),
        ], ['year']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
