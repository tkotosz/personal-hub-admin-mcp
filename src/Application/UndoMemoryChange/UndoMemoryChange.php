<?php

declare(strict_types=1);

namespace App\Application\UndoMemoryChange;

use App\Application\UndoMemoryChange\Component\CheckAction;
use App\Application\UndoMemoryChange\Component\UndoAction;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class UndoMemoryChange
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Undo memory change')
            ->pipe(CheckAction::class)
            ->pipe(UndoAction::class);
    }
}
