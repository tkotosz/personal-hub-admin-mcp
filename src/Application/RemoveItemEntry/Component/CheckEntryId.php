<?php

declare(strict_types=1);

namespace App\Application\RemoveItemEntry\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The note, link or file to take off. */
final readonly class CheckEntryId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given(
            $input->data,
            ['entryId' => InventoryInput::text(InventoryInput::MAX_TEXT)],
            ['entryId'],
        );

        return $given instanceof Problem ? $given : new Input(['id' => $given['entryId']]);
    }
}
