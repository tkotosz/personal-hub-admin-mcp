<?php

declare(strict_types=1);

namespace App\Application\ListRuleParts;

use App\Application\ListRuleParts\Component\CheckWanted;
use App\Application\ListRuleParts\Component\ReadParts;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What a rule can be built from. */
final readonly class ListRuleParts
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List rule parts')
            ->pipe(CheckWanted::class)
            ->pipe(ReadParts::class);
    }
}
