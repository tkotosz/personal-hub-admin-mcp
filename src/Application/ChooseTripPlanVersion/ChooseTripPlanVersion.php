<?php

declare(strict_types=1);

namespace App\Application\ChooseTripPlanVersion;

use App\Application\ChooseTripPlanVersion\Component\CheckVersion;
use App\Application\ChooseTripPlanVersion\Component\ChooseVersion;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Which of its versions a day goes by. */
final readonly class ChooseTripPlanVersion
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Choose trip plan version')
            ->pipe(CheckVersion::class)
            ->pipe(ChooseVersion::class);
    }
}
