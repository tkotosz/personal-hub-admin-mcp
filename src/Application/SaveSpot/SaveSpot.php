<?php

declare(strict_types=1);

namespace App\Application\SaveSpot;

use App\Application\SaveSpot\Component\CheckSpot;
use App\Application\SaveSpot\Component\KeepSpot;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An idea: a place the owner wants to visit, saved with what showed it, or added to the one it already is. */
final readonly class SaveSpot
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save spot')
            ->pipe(CheckSpot::class)
            ->pipe(KeepSpot::class);
    }
}
