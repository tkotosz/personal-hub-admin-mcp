<?php

declare(strict_types=1);

namespace App\Application\ReadTripPlan;

use App\Application\ReadTripPlan\Component\CheckTrip;
use App\Application\ReadTripPlan\Component\ReadPlan;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The plan of a trip with its days in short, or one of its days whole. */
final readonly class ReadTripPlan
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Read trip plan')
            ->pipe(CheckTrip::class)
            ->pipe(ReadPlan::class);
    }
}
