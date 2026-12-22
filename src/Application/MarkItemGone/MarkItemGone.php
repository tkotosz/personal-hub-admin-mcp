<?php

declare(strict_types=1);

namespace App\Application\MarkItemGone;

use App\Application\MarkItemGone\Component\CheckGoing;
use App\Application\MarkItemGone\Component\SaveGoing;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An item the owner no longer has, marked with what became of it. */
final readonly class MarkItemGone
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Mark item gone')
            ->pipe(CheckGoing::class)
            ->pipe(SaveGoing::class);
    }
}
