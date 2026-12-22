<?php

declare(strict_types=1);

namespace App\Application\ListStatements;

use App\Application\ListStatements\Component\CheckFilters;
use App\Application\ListStatements\Component\ReadStatements;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** Statements by the filters given, a page at a time. */
final readonly class ListStatements
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List statements')
            ->pipe(CheckFilters::class)
            ->pipe(ReadStatements::class);
    }
}
