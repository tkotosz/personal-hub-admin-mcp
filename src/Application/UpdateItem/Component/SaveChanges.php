<?php

declare(strict_types=1);

namespace App\Application\UpdateItem\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The changes saved, and the item as it is afterwards. */
final readonly class SaveChanges
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $item = InventoryAnswer::changed($this->gateway->execute('UpdateItem', $input->data), 'updateItem', 'item');

        return $item instanceof Problem ? $item : new Reply(['item' => InventoryRows::itemFacts($item)]);
    }
}
