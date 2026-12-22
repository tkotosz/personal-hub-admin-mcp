<?php

declare(strict_types=1);

namespace App\Application\FindItems;

use App\Application\FindItems\Component\CheckFilters;
use App\Application\FindItems\Component\ReadItems;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Items by words and filters, a page at a time. */
final readonly class FindItems
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find items')
            ->pipe(CheckFilters::class)
            ->pipe(ReadItems::class);
    }
}
