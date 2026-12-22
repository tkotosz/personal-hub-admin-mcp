<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Data;

/** A coupon as it was read, checked: its days in the owner's time zone (YYYY-MM-DD), both included. */
final readonly class Coupon
{
    /** @param array<string, mixed> $properties as Brain keeps them */
    public function __construct(
        public string $store,
        public string $title,
        public string $validFrom,
        public string $validTo,
        public array $properties,
        public ?string $conditions,
    ) {
    }
}
