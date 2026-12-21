<?php

declare(strict_types=1);

namespace App\Application\AddFilterRule;

use App\Application\AddFilterRule\Component\CheckRule;
use App\Application\AddFilterRule\Component\SaveRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class AddFilterRule
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add filter rule')
            ->pipe(CheckRule::class)
            ->pipe(SaveRule::class);
    }
}
