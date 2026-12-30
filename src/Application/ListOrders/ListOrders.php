<?php

declare(strict_types=1);

namespace App\Application\ListOrders;

use App\Application\ListOrders\Component\CheckFilters;
use App\Application\ListOrders\Component\ReadOrders;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the owner ordered online and waits for, or the orders that are closed. */
final readonly class ListOrders
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List orders')
            ->pipe(CheckFilters::class)
            ->pipe(ReadOrders::class);
    }
}
