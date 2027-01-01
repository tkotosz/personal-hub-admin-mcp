<?php

declare(strict_types=1);

namespace App\Application\DrawTripPlanDay;

use App\Application\DrawTripPlanDay\Component\CheckFile;
use App\Application\DrawTripPlanDay\Component\DrawWay;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The way of a day, or of one of its versions, from a GPX file. */
final readonly class DrawTripPlanDay
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Draw trip plan day')
            ->pipe(CheckFile::class)
            ->pipe(DrawWay::class);
    }
}
