<?php

declare(strict_types=1);

namespace App\Application\FindPhotos;

use App\Application\FindPhotos\Component\CheckFilters;
use App\Application\FindPhotos\Component\ReadPhotos;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Photos by when, where, who and words, a page at a time. */
final readonly class FindPhotos
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find photos')
            ->pipe(CheckFilters::class)
            ->pipe(ReadPhotos::class);
    }
}
