<?php

declare(strict_types=1);

namespace App\Application\MoveFile;

use App\Application\MoveFile\Component\CheckMove;
use App\Application\MoveFile\Component\SaveMove;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A file put where it belongs, or renamed: never over another one. */
final readonly class MoveFile
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Move file')
            ->pipe(CheckMove::class)
            ->pipe(SaveMove::class);
    }
}
