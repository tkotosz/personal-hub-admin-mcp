<?php

declare(strict_types=1);

namespace App\Application\Shared\Coupons;

use App\Application\Shared\BrainPayload;
use App\Domain\Gateway;
use App\Domain\Problem;
use DateTimeZone;

/** The coupons Brain has whose validity meets a span (either end open), used ones too. */
final readonly class CouponList
{
    public function __construct(private Gateway $gateway, private DateTimeZone $zone)
    {
    }

    /** @return list<KeptCoupon>|Problem */
    public function read(string $operation, ?string $from, ?string $to): array|Problem
    {
        $page = BrainPayload::query(
            $this->gateway->execute($operation, ['from' => $from, 'to' => $to]),
            'brainMemories',
        );
        if ($page instanceof Problem) {
            return $page;
        }
        if (!is_array($page['nodes'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        $coupons = [];
        foreach ($page['nodes'] as $row) {
            $coupon = KeptCoupon::from($row, $this->zone);
            if ($coupon === null) {
                return BrainPayload::unconfirmed(false);
            }
            $coupons[] = $coupon;
        }

        return $coupons;
    }
}
