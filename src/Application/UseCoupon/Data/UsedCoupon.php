<?php

declare(strict_types=1);

namespace App\Application\UseCoupon\Data;

use App\Domain\BrainMemoryId;

/** A coupon with the day it was used on it; the action that wrote it, null when it was there already. */
final readonly class UsedCoupon
{
    public function __construct(
        public BrainMemoryId $id,
        public string $title,
        public string $day,
        public ?string $actionId,
    ) {
    }
}
