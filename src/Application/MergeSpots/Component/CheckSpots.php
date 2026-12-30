<?php

declare(strict_types=1);

namespace App\Application\MergeSpots\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** Which spot stays, and which one becomes part of it. */
final readonly class CheckSpots
{
    public function __invoke(Input $input): Input|Problem
    {
        $id = InventoryInput::text(InventoryInput::MAX_TEXT);
        $given = InventoryInput::given($input->data, ['keep' => $id, 'merge' => $id], ['keep', 'merge']);
        if ($given instanceof Problem) {
            return $given;
        }

        return $given['keep'] === $given['merge']
            ? new Problem('invalid_input', 'keep and merge must be two different spots.')
            : new Input($given);
    }
}
