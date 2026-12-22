<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Data;

use App\Application\Shared\Coupons\KeptCoupon;

/** The coupon, the same one when Brain already has it, and whether that one still needs its store and its note. */
final readonly class FoundCoupon
{
    public function __construct(
        public Coupon $coupon,
        public ?KeptCoupon $kept,
        public bool $needsStore,
        public bool $needsNote,
    ) {
    }
}
