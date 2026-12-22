<?php

declare(strict_types=1);

namespace App\Application\AddPurchase\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The order, and each of its items. */
final readonly class CheckPurchase
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'shop' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'seller' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'orderNumber' => InventoryInput::text(InventoryInput::MAX_SHORT_TEXT),
            'orderedOn' => InventoryInput::day(...),
            'total' => InventoryInput::money(...),
            'orderLink' => InventoryInput::webAddress(...),
            'items' => InventoryInput::items(...),
        ], ['shop', 'orderedOn', 'items']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
