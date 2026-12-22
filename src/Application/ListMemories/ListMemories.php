<?php

declare(strict_types=1);

namespace App\Application\ListMemories;

use App\Application\ListMemories\Component\CheckList;
use App\Application\ListMemories\Component\ReadList;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's memories of one kind, the latest first. */
final readonly class ListMemories
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List memories')
            ->pipe(CheckList::class)
            ->pipe(ReadList::class);
    }
}
