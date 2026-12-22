<?php

declare(strict_types=1);

namespace App\Application\LoadMind;

use App\Application\LoadMind\Component\ReadMind;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What guides Claude in every conversation, and which skills there are: only what the owner approved. */
final readonly class LoadMind
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Load the mind')
            ->pipe(ReadMind::class);
    }
}
