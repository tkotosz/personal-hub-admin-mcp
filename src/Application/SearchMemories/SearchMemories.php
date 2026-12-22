<?php

declare(strict_types=1);

namespace App\Application\SearchMemories;

use App\Application\SearchMemories\Component\CheckSearch;
use App\Application\SearchMemories\Component\FindMemories;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Memories found by words and by meaning, in either mind. */
final readonly class SearchMemories
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Search memories')
            ->pipe(CheckSearch::class)
            ->pipe(FindMemories::class);
    }
}
