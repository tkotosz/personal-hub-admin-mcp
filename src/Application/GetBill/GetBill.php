<?php

declare(strict_types=1);

namespace App\Application\GetBill;

use App\Application\GetBill\Component\CheckBillId;
use App\Application\GetBill\Component\ReadBill;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One bill in full. */
final readonly class GetBill
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get bill')
            ->pipe(CheckBillId::class)
            ->pipe(ReadBill::class);
    }
}
