<?php

declare(strict_types=1);

namespace App\Application\SaveMeal;

use App\Application\SaveMeal\Component\CheckMeal;
use App\Application\SaveMeal\Component\KeepMeal;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What a meal of a day was. */
final readonly class SaveMeal
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save meal')
            ->pipe(CheckMeal::class)
            ->pipe(KeepMeal::class);
    }
}
