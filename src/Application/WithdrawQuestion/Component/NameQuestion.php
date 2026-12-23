<?php

declare(strict_types=1);

namespace App\Application\WithdrawQuestion\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class NameQuestion
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'questionId' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ], ['questionId']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
