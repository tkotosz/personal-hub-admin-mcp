<?php

declare(strict_types=1);

namespace App\Application\Search;

use App\Application\Search\Component\CheckInput;
use App\Application\Search\Component\FindResults;
use App\Application\Search\Component\ShapeResults;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class Search
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Search records')
            ->pipe(CheckInput::class)
            ->pipe(FindResults::class)
            ->pipe(ShapeResults::class);
    }
}
