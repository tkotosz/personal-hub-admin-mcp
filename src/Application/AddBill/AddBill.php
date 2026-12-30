<?php

declare(strict_types=1);

namespace App\Application\AddBill;

use App\Application\AddBill\Component\CheckNewBill;
use App\Application\AddBill\Component\SaveBill;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A bill that has no PDF, entered by hand, with its photo when there is one. */
final readonly class AddBill
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add bill')
            ->pipe(CheckNewBill::class)
            ->pipe(SaveBill::class);
    }
}
