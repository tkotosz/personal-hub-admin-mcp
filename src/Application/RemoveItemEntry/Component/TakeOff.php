<?php

declare(strict_types=1);

namespace App\Application\RemoveItemEntry\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The entry removed, and the item it was on. */
final readonly class TakeOff
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $item = InventoryAnswer::changed(
            $this->gateway->execute('RemoveItemEntry', $input->data),
            'removeItemEntry',
            'item',
        );

        return $item instanceof Problem ? $item : new Reply([
            'removedEntryId' => $input->data['id'],
            'item' => InventoryRows::named($item),
        ]);
    }
}
