<?php

declare(strict_types=1);

namespace App\Application\AssignBill;

use App\Application\AssignBill\Component\CheckPlace;
use App\Application\AssignBill\Component\GivePlace;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A bill given its property, or kept as the owner's own. */
final readonly class AssignBill
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Assign bill')
            ->pipe(CheckPlace::class)
            ->pipe(GivePlace::class);
    }
}
