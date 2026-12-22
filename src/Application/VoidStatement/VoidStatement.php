<?php

declare(strict_types=1);

namespace App\Application\VoidStatement;

use App\Application\Shared\Bills\CheckStatementId;
use App\Application\VoidStatement\Component\VoidIt;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A sent statement voided because of a mistake. */
final readonly class VoidStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Void statement')
            ->pipe(CheckStatementId::class)
            ->pipe(VoidIt::class);
    }
}
