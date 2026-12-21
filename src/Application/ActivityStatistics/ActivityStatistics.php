<?php

declare(strict_types=1);

namespace App\Application\ActivityStatistics;

use App\Application\ActivityStatistics\Component\CheckInput;
use App\Application\ActivityStatistics\Component\ReadTotals;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class ActivityStatistics
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Activity statistics')
            ->pipe(CheckInput::class)
            ->pipe(ReadTotals::class);
    }
}
