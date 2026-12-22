<?php

declare(strict_types=1);

namespace App\Application\ListRules;

use App\Application\ListRules\Component\CheckPage;
use App\Application\ListRules\Component\ReadRules;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The owner's rules by name, a page of them. */
final readonly class ListRules
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List rules')
            ->pipe(CheckPage::class)
            ->pipe(ReadRules::class);
    }
}
