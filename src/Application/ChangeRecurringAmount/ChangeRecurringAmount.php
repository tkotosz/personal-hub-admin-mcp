<?php

declare(strict_types=1);

namespace App\Application\ChangeRecurringAmount;

use App\Application\ChangeRecurringAmount\Component\CheckAmount;
use App\Application\ChangeRecurringAmount\Component\SaveAmount;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A recurring bill's amount changed from a month on. */
final readonly class ChangeRecurringAmount
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Change recurring amount')
            ->pipe(CheckAmount::class)
            ->pipe(SaveAmount::class);
    }
}
