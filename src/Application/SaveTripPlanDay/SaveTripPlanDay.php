<?php

declare(strict_types=1);

namespace App\Application\SaveTripPlanDay;

use App\Application\SaveTripPlanDay\Component\CheckDay;
use App\Application\SaveTripPlanDay\Component\KeepDay;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One day of a plan, saved whole. */
final readonly class SaveTripPlanDay
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save trip plan day')
            ->pipe(CheckDay::class)
            ->pipe(KeepDay::class);
    }
}
