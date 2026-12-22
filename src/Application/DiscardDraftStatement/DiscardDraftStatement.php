<?php

declare(strict_types=1);

namespace App\Application\DiscardDraftStatement;

use App\Application\DiscardDraftStatement\Component\RemoveDraft;
use App\Application\Shared\Bills\CheckStatementId;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A draft statement thrown away. */
final readonly class DiscardDraftStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Discard draft statement')
            ->pipe(CheckStatementId::class)
            ->pipe(RemoveDraft::class);
    }
}
