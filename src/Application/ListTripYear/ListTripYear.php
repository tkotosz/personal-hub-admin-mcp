<?php

declare(strict_types=1);

namespace App\Application\ListTripYear;

use App\Application\ListTripYear\Component\CheckYear;
use App\Application\ListTripYear\Component\ReadYear;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's trips of a year, with what is due next and the days off. */
final readonly class ListTripYear
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List trip year')
            ->pipe(CheckYear::class)
            ->pipe(ReadYear::class);
    }
}
