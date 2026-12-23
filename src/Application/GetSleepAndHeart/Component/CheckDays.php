<?php

declare(strict_types=1);

namespace App\Application\GetSleepAndHeart\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** How fine the course is, and from which day to before which. */
final readonly class CheckDays
{
    public const array PERIODS = ['DAY', 'WEEK', 'MONTH'];

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'by' => InventoryInput::oneOf(self::PERIODS),
            'from' => InventoryInput::day(...),
            'to' => InventoryInput::day(...),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['by' => 'WEEK']);
    }
}
