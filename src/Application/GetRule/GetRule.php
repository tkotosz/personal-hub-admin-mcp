<?php

declare(strict_types=1);

namespace App\Application\GetRule;

use App\Application\GetRule\Component\CheckRuleId;
use App\Application\GetRule\Component\ReadRule;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One rule in full, with its latest runs. */
final readonly class GetRule
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get rule')
            ->pipe(CheckRuleId::class)
            ->pipe(ReadRule::class);
    }
}
