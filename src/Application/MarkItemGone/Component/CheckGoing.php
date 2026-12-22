<?php

declare(strict_types=1);

namespace App\Application\MarkItemGone\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The item, what became of it, and when. */
final readonly class CheckGoing
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'itemId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'status' => InventoryInput::oneOf(InventoryInput::GONE),
            'on' => InventoryInput::day(...),
            'amount' => InventoryInput::money(...),
        ], ['itemId', 'status']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
