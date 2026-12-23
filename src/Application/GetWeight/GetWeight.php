<?php

declare(strict_types=1);

namespace App\Application\GetWeight;

use App\Application\GetWeight\Component\CheckPeriod;
use App\Application\GetWeight\Component\ReadWeight;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetWeight
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get weight')
            ->pipe(CheckPeriod::class)
            ->pipe(ReadWeight::class);
    }
}
