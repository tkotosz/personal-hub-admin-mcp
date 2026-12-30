<?php

declare(strict_types=1);

namespace App\Application\FindOnMap;

use App\Application\FindOnMap\Component\CheckQuery;
use App\Application\FindOnMap\Component\SearchMap;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Where a place is, from OpenStreetMap. */
final readonly class FindOnMap
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find on map')
            ->pipe(CheckQuery::class)
            ->pipe(SearchMap::class);
    }
}
