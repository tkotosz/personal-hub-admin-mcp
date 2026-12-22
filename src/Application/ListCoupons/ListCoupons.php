<?php

declare(strict_types=1);

namespace App\Application\ListCoupons;

use App\Application\ListCoupons\Component\ReadOpenCoupons;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The coupons still to use: not used, and their last day not over. */
final readonly class ListCoupons
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'List coupons')
            ->pipe(ReadOpenCoupons::class);
    }
}
