<?php

declare(strict_types=1);

namespace App\Application\AddLap;

use App\Application\AddLap\Component\CheckRides;
use App\Application\AddLap\Component\KeepLap;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A lap around a lake that was not found by itself. */
final readonly class AddLap
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add lap')
            ->pipe(CheckRides::class)
            ->pipe(KeepLap::class);
    }
}
