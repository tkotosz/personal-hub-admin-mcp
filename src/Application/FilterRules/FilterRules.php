<?php

declare(strict_types=1);

namespace App\Application\FilterRules;

use App\Application\FilterRules\Component\ReadRules;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class FilterRules
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Filter rules')
            ->pipe(ReadRules::class);
    }
}
