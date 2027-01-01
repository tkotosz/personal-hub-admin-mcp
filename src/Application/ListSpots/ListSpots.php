<?php

declare(strict_types=1);

namespace App\Application\ListSpots;

use App\Application\ListSpots\Component\CheckFilters;
use App\Application\ListSpots\Component\ReadSpots;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's ideas: the places they want to visit, or were at. */
final readonly class ListSpots
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List spots')
            ->pipe(CheckFilters::class)
            ->pipe(ReadSpots::class);
    }
}
