<?php

declare(strict_types=1);

namespace App\Application\FindFoods;

use App\Application\FindFoods\Component\CheckWords;
use App\Application\FindFoods\Component\ReadFoods;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's table of foods, and the usual meals. */
final readonly class FindFoods
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Find foods')
            ->pipe(CheckWords::class)
            ->pipe(ReadFoods::class);
    }
}
