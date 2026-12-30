<?php

declare(strict_types=1);

namespace App\Application\SpotsNear;

use App\Application\SpotsNear\Component\CheckReach;
use App\Application\SpotsNear\Component\ReadNear;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What else is saved near a spot, and where along the way. */
final readonly class SpotsNear
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Spots near')
            ->pipe(CheckReach::class)
            ->pipe(ReadNear::class);
    }
}
