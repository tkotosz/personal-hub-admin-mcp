<?php

declare(strict_types=1);

namespace App\Application\ListOrders\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The open orders, unless the closed ones are asked for: those come a page at a time. */
final readonly class CheckFilters
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'closed' => BillInput::flag(...),
            'first' => InventoryInput::between(1, InventoryInput::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);

        return $given instanceof Problem
            ? $given
            : new Input($given + ['closed' => false, 'first' => 20, 'after' => null]);
    }
}
