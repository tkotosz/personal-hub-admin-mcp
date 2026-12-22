<?php

declare(strict_types=1);

namespace App\Application\ListBills;

use App\Application\ListBills\Component\CheckFilters;
use App\Application\ListBills\Component\ReadBills;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Bills by the filters given, a page at a time. */
final readonly class ListBills
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List bills')
            ->pipe(CheckFilters::class)
            ->pipe(ReadBills::class);
    }
}
