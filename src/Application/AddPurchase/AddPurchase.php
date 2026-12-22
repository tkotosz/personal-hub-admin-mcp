<?php

declare(strict_types=1);

namespace App\Application\AddPurchase;

use App\Application\AddPurchase\Component\CheckPurchase;
use App\Application\AddPurchase\Component\SavePurchase;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One order added with its items. */
final readonly class AddPurchase
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add purchase')
            ->pipe(CheckPurchase::class)
            ->pipe(SavePurchase::class);
    }
}
