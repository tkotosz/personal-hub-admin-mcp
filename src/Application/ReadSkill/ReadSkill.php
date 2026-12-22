<?php

declare(strict_types=1);

namespace App\Application\ReadSkill;

use App\Application\ReadSkill\Component\FindSkill;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One skill in full: the text the owner approved, and apart from it a version that waits. */
final readonly class ReadSkill
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Read a skill')
            ->pipe(FindSkill::class);
    }
}
