<?php

declare(strict_types=1);

namespace App\Application\GetStatement;

use App\Application\GetStatement\Component\ReadStatement;
use App\Application\Shared\Bills\CheckStatementId;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One statement with everything its message is written from. */
final readonly class GetStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get statement')
            ->pipe(CheckStatementId::class)
            ->pipe(ReadStatement::class);
    }
}
