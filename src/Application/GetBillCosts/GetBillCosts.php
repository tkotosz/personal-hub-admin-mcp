<?php

declare(strict_types=1);

namespace App\Application\GetBillCosts;

use App\Application\GetBillCosts\Component\CheckMonths;
use App\Application\GetBillCosts\Component\ReadCosts;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** What the bills of some months add up to, as the service computes it. */
final readonly class GetBillCosts
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get bill costs')
            ->pipe(CheckMonths::class)
            ->pipe(ReadCosts::class);
    }
}
