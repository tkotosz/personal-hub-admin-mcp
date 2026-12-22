<?php

declare(strict_types=1);

namespace App\Application\TryRule;

use App\Application\TryRule\Component\CheckTrial;
use App\Application\TryRule\Component\Simulate;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What a rule would do, without doing it. */
final readonly class TryRule
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Try rule')
            ->pipe(CheckTrial::class)
            ->pipe(Simulate::class);
    }
}
