<?php

declare(strict_types=1);

namespace App\Application\UpdateSpot;

use App\Application\UpdateSpot\Component\CheckChanges;
use App\Application\UpdateSpot\Component\SaveChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A spot corrected, or marked as one the owner was at. */
final readonly class UpdateSpot
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Update spot')
            ->pipe(CheckChanges::class)
            ->pipe(SaveChanges::class);
    }
}
