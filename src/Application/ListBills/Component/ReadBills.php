<?php

declare(strict_types=1);

namespace App\Application\ListBills\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The page of bills, the latest usage period first. */
final readonly class ReadBills
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = BillAnswer::page($this->gateway->execute('ListBills', $input->data), 'bills');

        return $page instanceof Problem ? $page : new Reply([
            'bills' => array_map(BillRows::listed(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
