<?php

declare(strict_types=1);

namespace App\Application\GetItem\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The item to read. */
final readonly class CheckItemId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given(
            $input->data,
            ['itemId' => InventoryInput::text(InventoryInput::MAX_TEXT)],
            ['itemId'],
        );

        return $given instanceof Problem ? $given : new Input(['id' => $given['itemId']]);
    }
}
