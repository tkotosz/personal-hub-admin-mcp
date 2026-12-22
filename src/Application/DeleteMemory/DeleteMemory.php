<?php

declare(strict_types=1);

namespace App\Application\DeleteMemory;

use App\Application\DeleteMemory\Component\CheckDeletion;
use App\Application\DeleteMemory\Component\DeleteIt;
use App\Application\DeleteMemory\Component\ProtectGuidance;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A memory is deleted, unless it guides the agents: only the owner takes guidance away. */
final readonly class DeleteMemory
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Delete a memory')
            ->pipe(CheckDeletion::class)
            ->pipe(ProtectGuidance::class)
            ->pipe(DeleteIt::class);
    }
}
