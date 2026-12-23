<?php

declare(strict_types=1);

namespace App\Application\ListSourceItems;

use App\Application\ListSourceItems\Component\CheckSource;
use App\Application\ListSourceItems\Component\ReadItems;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the hub brought in from outside, the latest first. */
final readonly class ListSourceItems
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List source items')
            ->pipe(CheckSource::class)
            ->pipe(ReadItems::class);
    }
}
