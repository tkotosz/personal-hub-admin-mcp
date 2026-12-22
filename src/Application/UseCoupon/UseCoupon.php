<?php

declare(strict_types=1);

namespace App\Application\UseCoupon;

use App\Application\UseCoupon\Component\CheckUse;
use App\Application\UseCoupon\Component\MarkUsed;
use App\Application\UseCoupon\Component\WithdrawItsReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A coupon was used: the day is written on it and its reminder is withdrawn. The coupon stays in Brain. */
final readonly class UseCoupon
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Use coupon')
            ->pipe(CheckUse::class)
            ->pipe(MarkUsed::class)
            ->pipe(WithdrawItsReminder::class);
    }
}
