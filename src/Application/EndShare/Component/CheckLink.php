<?php

declare(strict_types=1);

namespace App\Application\EndShare\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckLink
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'link' => InventoryInput::text(InventoryInput::MAX_ADDRESS),
        ], ['link']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
