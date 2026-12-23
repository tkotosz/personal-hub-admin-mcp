<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal;

use App\Application\SaveUsualMeal\Component\CheckUsualMeal;
use App\Application\SaveUsualMeal\Component\KeepUsualMeal;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Foods often eaten together, under one name. */
final readonly class SaveUsualMeal
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save usual meal')
            ->pipe(CheckUsualMeal::class)
            ->pipe(KeepUsualMeal::class);
    }
}
