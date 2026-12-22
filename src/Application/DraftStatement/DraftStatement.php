<?php

declare(strict_types=1);

namespace App\Application\DraftStatement;

use App\Application\DraftStatement\Component\CheckDraft;
use App\Application\DraftStatement\Component\SaveDraft;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A month's draft statement of a property. */
final readonly class DraftStatement
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Draft statement')
            ->pipe(CheckDraft::class)
            ->pipe(SaveDraft::class);
    }
}
