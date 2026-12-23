<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal;

use App\Application\RemoveMeal\Component\CheckMealOfDay;
use App\Application\RemoveMeal\Component\ForgetMeal;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What was told of a meal, forgotten. */
final readonly class RemoveMeal
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Remove meal')
            ->pipe(CheckMealOfDay::class)
            ->pipe(ForgetMeal::class);
    }
}
