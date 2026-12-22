<?php

declare(strict_types=1);

namespace App\Application\ListCoupons\Component;

use App\Application\Shared\Coupons\CouponList;
use App\Application\Shared\Coupons\KeptCoupon;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/** The ones valid today first, then those still to start; of each, the first to end first. */
final readonly class ReadOpenCoupons
{
    public function __construct(
        private CouponList $coupons,
        private ClockInterface $clock,
        private DateTimeZone $zone,
    ) {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $now = $this->clock->now()->setTimezone($this->zone);
        $coupons = $this->coupons->read('ListCoupons', $now->format(DateTimeImmutable::ATOM), null);
        if ($coupons instanceof Problem) {
            return $coupons;
        }
        $today = $now->format('Y-m-d');
        $open = [];
        foreach ($coupons as $coupon) {
            if ($coupon->usedOn() === null) {
                $open[] = self::row($coupon, $today);
            }
        }
        usort($open, static fn(array $a, array $b): int => [$b['validToday'], $a['validTo']]
            <=> [$a['validToday'], $b['validTo']]);

        return new Reply(['today' => $today, 'coupons' => $open]);
    }

    /** @return array<string, mixed> */
    private static function row(KeptCoupon $coupon, string $today): array
    {
        return [
            'couponId' => $coupon->id->asString(),
            'title' => $coupon->title,
            'validFrom' => $coupon->validFrom,
            'validTo' => $coupon->validTo,
            'validToday' => $coupon->validFrom !== null && $coupon->validFrom <= $today,
            'barcode' => $coupon->properties['barcode'] ?? null,
            'minimumSpend' => $coupon->properties['minimum_spend'] ?? null,
            'paperOnly' => $coupon->properties['paper_only'] ?? null,
            'adminPath' => KeptCoupon::page($coupon->id),
        ];
    }
}
