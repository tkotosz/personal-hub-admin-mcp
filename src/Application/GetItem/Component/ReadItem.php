<?php

declare(strict_types=1);

namespace App\Application\GetItem\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The item with its purchase, notes, links and files. */
final readonly class ReadItem
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $item = InventoryAnswer::one($this->gateway->execute('GetItem', $input->data), 'item');

        return $item instanceof Problem ? $item : new Reply(['item' => InventoryRows::wholeItem($item)]);
    }
}
