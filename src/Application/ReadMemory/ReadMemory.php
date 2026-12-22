<?php

declare(strict_types=1);

namespace App\Application\ReadMemory;

use App\Application\ReadMemory\Component\CountTheOpening;
use App\Application\ReadMemory\Component\FindMemory;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One memory of either mind in full: its notes, links and everything else it has. Opening it counts a little for it. */
final readonly class ReadMemory
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Read a memory')
            ->pipe(FindMemory::class)
            ->pipe(CountTheOpening::class);
    }
}
