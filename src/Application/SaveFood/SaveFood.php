<?php

declare(strict_types=1);

namespace App\Application\SaveFood;

use App\Application\SaveFood\Component\CheckFood;
use App\Application\SaveFood\Component\KeepFood;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A food added to the table, or one corrected. */
final readonly class SaveFood
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save food')
            ->pipe(CheckFood::class)
            ->pipe(KeepFood::class);
    }
}
