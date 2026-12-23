<?php

declare(strict_types=1);

namespace App\Application\SaveRule;

use App\Application\SaveRule\Component\CheckRule;
use App\Application\SaveRule\Component\KeepRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A new rule, or a new version of one that is there. */
final readonly class SaveRule
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Save rule')
            ->pipe(CheckRule::class)
            ->pipe(KeepRule::class);
    }
}
