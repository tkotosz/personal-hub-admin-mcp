<?php

declare(strict_types=1);

namespace App\Application\AddPurchase\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The order saved, with its items as they are kept. */
final readonly class SavePurchase
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $purchase = InventoryAnswer::changed(
            $this->gateway->execute('AddPurchase', $input->data),
            'createPurchase',
            'purchase',
        );

        return $purchase instanceof Problem ? $purchase : new Reply([
            'purchase' => InventoryRows::purchase($purchase),
            'items' => array_map(InventoryRows::item(...), InventoryAnswer::rows($purchase['items'] ?? null) ?? []),
        ]);
    }
}
