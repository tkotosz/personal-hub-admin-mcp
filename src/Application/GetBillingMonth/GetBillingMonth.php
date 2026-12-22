<?php

declare(strict_types=1);

namespace App\Application\GetBillingMonth;

use App\Application\GetBillingMonth\Component\CheckMonth;
use App\Application\GetBillingMonth\Component\GroupByProperty;
use App\Application\GetBillingMonth\Component\ReadMonth;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the monthly run of a month starts from, by property. */
final readonly class GetBillingMonth
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get billing month')
            ->pipe(CheckMonth::class)
            ->pipe(ReadMonth::class)
            ->pipe(GroupByProperty::class);
    }
}
