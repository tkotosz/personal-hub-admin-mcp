<?php

declare(strict_types=1);

namespace App\Application\GetFoodDays;

use App\Application\GetFoodDays\Component\CheckFoodDays;
use App\Application\GetFoodDays\Component\ReadFoodDays;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the owner ate on each day, and what was ordered for it. */
final readonly class GetFoodDays
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get food days')
            ->pipe(CheckFoodDays::class)
            ->pipe(ReadFoodDays::class);
    }
}
