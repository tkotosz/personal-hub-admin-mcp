<?php

declare(strict_types=1);

namespace App\Application\MarkStatementPaid;

use App\Application\MarkStatementPaid\Component\MarkPaid;
use App\Application\Shared\Bills\CheckStatementId;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A sent statement marked paid. */
final readonly class MarkStatementPaid
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Mark statement paid')
            ->pipe(CheckStatementId::class)
            ->pipe(MarkPaid::class);
    }
}
