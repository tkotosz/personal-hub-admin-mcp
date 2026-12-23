<?php

declare(strict_types=1);

namespace App\Application\GetRuleRun;

use App\Application\GetRuleRun\Component\CheckRunId;
use App\Application\GetRuleRun\Component\ReadRun;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One run of a rule, step by step. */
final readonly class GetRuleRun
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get rule run')
            ->pipe(CheckRunId::class)
            ->pipe(ReadRun::class);
    }
}
