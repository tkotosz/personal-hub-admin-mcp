<?php

declare(strict_types=1);

namespace App\Application\ShareStatement;

use App\Application\Shared\Bills\CheckStatementId;
use App\Application\ShareStatement\Component\MakeLink;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The public link to a statement's documents. */
final readonly class ShareStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Share statement')
            ->pipe(CheckStatementId::class)
            ->pipe(MakeLink::class);
    }
}
