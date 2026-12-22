<?php

declare(strict_types=1);

namespace App\Application\ReviseStatement;

use App\Application\ReviseStatement\Component\CheckChanges;
use App\Application\ReviseStatement\Component\SaveChanges;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A draft statement changed until the owner approves it. */
final readonly class ReviseStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Revise statement')
            ->pipe(CheckChanges::class)
            ->pipe(SaveChanges::class);
    }
}
