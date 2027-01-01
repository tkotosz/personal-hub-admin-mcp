<?php

declare(strict_types=1);

namespace App\Application\ChangeLap;

use App\Application\ChangeLap\Component\CheckChanges;
use App\Application\ChangeLap\Component\KeepChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the owner says about a lap: that it was none, its title, why it is not the fastest. */
final readonly class ChangeLap
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Change lap')
            ->pipe(CheckChanges::class)
            ->pipe(KeepChanges::class);
    }
}
