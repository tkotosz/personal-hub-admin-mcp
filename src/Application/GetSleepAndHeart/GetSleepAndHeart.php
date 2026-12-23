<?php

declare(strict_types=1);

namespace App\Application\GetSleepAndHeart;

use App\Application\GetSleepAndHeart\Component\CheckDays;
use App\Application\GetSleepAndHeart\Component\ReadSleepAndHeart;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetSleepAndHeart
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get sleep and heart')
            ->pipe(CheckDays::class)
            ->pipe(ReadSleepAndHeart::class);
    }
}
