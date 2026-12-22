<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Data;

use App\Domain\BrainMemoryId;

/** The coupon found or new, and its store's memory; null when Brain has none, or none is needed. */
final readonly class CouponAtStore
{
    public function __construct(public FoundCoupon $found, public ?BrainMemoryId $store)
    {
    }
}
