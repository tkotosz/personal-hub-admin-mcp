<?php

declare(strict_types=1);

namespace App\Application\GetWeight\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Photos\PhotoInput;
use App\Domain\Input;
use App\Domain\Problem;

/** How fine the course is, and from when to when. */
final readonly class CheckPeriod
{
    public const array PERIODS = ['DAY', 'WEEK', 'MONTH'];

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'by' => InventoryInput::oneOf(self::PERIODS),
            'from' => PhotoInput::moment(...),
            'to' => PhotoInput::moment(...),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['by' => 'WEEK']);
    }
}
