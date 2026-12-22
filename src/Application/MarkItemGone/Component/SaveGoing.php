<?php

declare(strict_types=1);

namespace App\Application\MarkItemGone\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The item marked gone, as it is afterwards. */
final readonly class SaveGoing
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $item = InventoryAnswer::changed($this->gateway->execute('MarkItemGone', $input->data), 'markItemGone', 'item');

        return $item instanceof Problem ? $item : new Reply(['item' => InventoryRows::itemFacts($item)]);
    }
}
