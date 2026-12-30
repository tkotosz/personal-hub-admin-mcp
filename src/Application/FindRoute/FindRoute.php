<?php

declare(strict_types=1);

namespace App\Application\FindRoute;

use App\Application\FindRoute\Component\CheckSearch;
use App\Application\FindRoute\Component\SearchRoutes;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Marked bike and hiking routes, from OpenStreetMap. */
final readonly class FindRoute
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find route')
            ->pipe(CheckSearch::class)
            ->pipe(SearchRoutes::class);
    }
}
