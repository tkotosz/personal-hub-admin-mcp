<?php

declare(strict_types=1);

namespace App\Application\AddCoupon;

use App\Application\AddCoupon\Component\CheckCoupon;
use App\Application\AddCoupon\Component\FindSameCoupon;
use App\Application\AddCoupon\Component\FindStore;
use App\Application\AddCoupon\Component\SaveCoupon;
use App\Application\AddCoupon\Component\SetItsReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/**
 * A store's coupon becomes a memory linked with its store, its conditions a note, with one reminder
 * for the days it helps. Doing it again finds the coupon and does only what is still missing.
 */
final readonly class AddCoupon
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Add coupon')
            ->pipe(CheckCoupon::class)
            ->pipe(FindSameCoupon::class)
            ->pipe(FindStore::class)
            ->pipe(SaveCoupon::class)
            ->pipe(SetItsReminder::class);
    }
}
