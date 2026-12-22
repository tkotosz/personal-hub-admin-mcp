<?php

declare(strict_types=1);

namespace App\Application\FindItems\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The page of items, the latest arrived first. */
final readonly class ReadItems
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = InventoryAnswer::page($this->gateway->execute('FindItems', $input->data), 'items');

        return $page instanceof Problem ? $page : new Reply([
            'items' => array_map(InventoryRows::item(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
