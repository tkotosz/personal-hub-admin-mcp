<?php

declare(strict_types=1);

namespace App\Application\GetSpending;

use App\Application\GetSpending\Component\CheckInput;
use App\Application\GetSpending\Component\ReadSpending;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetSpending
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get spending')
            ->pipe(CheckInput::class)
            ->pipe(ReadSpending::class);
    }
}
