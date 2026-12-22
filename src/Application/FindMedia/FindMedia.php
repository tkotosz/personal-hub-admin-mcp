<?php

declare(strict_types=1);

namespace App\Application\FindMedia;

use App\Application\FindMedia\Component\CheckFilters;
use App\Application\FindMedia\Component\ReadEntries;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the owner watched, read and played, or wants to: a page of it. */
final readonly class FindMedia
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find media')
            ->pipe(CheckFilters::class)
            ->pipe(ReadEntries::class);
    }
}
