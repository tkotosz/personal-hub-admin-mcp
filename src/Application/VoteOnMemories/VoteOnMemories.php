<?php

declare(strict_types=1);

namespace App\Application\VoteOnMemories;

use App\Application\VoteOnMemories\Component\CastVotes;
use App\Application\VoteOnMemories\Component\CheckVotes;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An agent says which memories helped, and which were there and did not: that decides the core. */
final readonly class VoteOnMemories
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Vote on memories')
            ->pipe(CheckVotes::class)
            ->pipe(CastVotes::class);
    }
}
