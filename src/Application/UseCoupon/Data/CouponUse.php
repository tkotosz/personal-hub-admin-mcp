<?php

declare(strict_types=1);

namespace App\Application\UseCoupon\Data;

use App\Domain\BrainMemoryId;

/** Which coupon was used, and on which day. */
final readonly class CouponUse
{
    public function __construct(public BrainMemoryId $id, public string $day)
    {
    }
}
