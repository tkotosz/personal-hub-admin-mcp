<?php

declare(strict_types=1);

namespace App\Application\FindAnime;

use App\Application\FindAnime\Component\CheckTitles;
use App\Application\FindAnime\Component\SearchTitles;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Which anime are meant by some titles. */
final readonly class FindAnime
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find anime')
            ->pipe(CheckTitles::class)
            ->pipe(SearchTitles::class);
    }
}
