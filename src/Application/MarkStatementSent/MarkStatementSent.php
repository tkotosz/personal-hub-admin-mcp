<?php

declare(strict_types=1);

namespace App\Application\MarkStatementSent;

use App\Application\MarkStatementSent\Component\CheckApproval;
use App\Application\MarkStatementSent\Component\MarkSent;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A draft marked sent with the total the owner approved. */
final readonly class MarkStatementSent
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Mark statement sent')
            ->pipe(CheckApproval::class)
            ->pipe(MarkSent::class);
    }
}
