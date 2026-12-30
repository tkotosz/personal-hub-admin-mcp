<?php

declare(strict_types=1);

namespace App\Application\MergeSpots;

use App\Application\MergeSpots\Component\CheckSpots;
use App\Application\MergeSpots\Component\MakeOne;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Two spots that turned out to be one place, made one. */
final readonly class MergeSpots
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Merge spots')
            ->pipe(CheckSpots::class)
            ->pipe(MakeOne::class);
    }
}
