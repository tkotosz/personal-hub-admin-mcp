<?php

declare(strict_types=1);

namespace App\Application\UpdateItem\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The item, and what changes: a field left out stays, one given as null is cleared. */
final readonly class CheckChanges
{
    public function __invoke(Input $input): Input|Problem
    {
        $item = InventoryInput::given(
            $input->data,
            ['itemId' => InventoryInput::text(InventoryInput::MAX_TEXT)],
            ['itemId'],
        );
        if ($item instanceof Problem) {
            return $item;
        }
        $changes = InventoryInput::changes($input->data, InventoryInput::itemFields() + [
            'purchaseId' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);
        if ($changes instanceof Problem) {
            return $changes;
        }

        return $changes === []
            ? new Problem('invalid_input', 'Give at least one field to change.')
            : new Input(['id' => $item['itemId'], 'input' => $changes]);
    }
}
