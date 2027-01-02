<?php

declare(strict_types=1);

namespace App\Application\ChangeTripPlanPlaces;

use App\Application\ChangeTripPlanPlaces\Component\ChangePlaces;
use App\Application\ChangeTripPlanPlaces\Component\CheckPlaces;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Places on a way of a day: some more, some less, some changed. */
final readonly class ChangeTripPlanPlaces
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Change trip plan places')
            ->pipe(CheckPlaces::class)
            ->pipe(ChangePlaces::class);
    }
}
