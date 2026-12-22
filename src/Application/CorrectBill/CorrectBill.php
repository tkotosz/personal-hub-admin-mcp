<?php

declare(strict_types=1);

namespace App\Application\CorrectBill;

use App\Application\CorrectBill\Component\CheckFields;
use App\Application\CorrectBill\Component\SaveFields;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A bill's fields filled in or fixed by hand. */
final readonly class CorrectBill
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Correct bill')
            ->pipe(CheckFields::class)
            ->pipe(SaveFields::class);
    }
}
