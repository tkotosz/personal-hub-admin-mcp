<?php

declare(strict_types=1);

namespace App\Application\ListMemoryChanges;

use App\Application\ListMemoryChanges\Component\CheckPage;
use App\Application\ListMemoryChanges\Component\ReadChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What was changed in the brain, the newest first, each with the action to undo it by. */
final readonly class ListMemoryChanges
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List memory changes')
            ->pipe(CheckPage::class)
            ->pipe(ReadChanges::class);
    }
}
