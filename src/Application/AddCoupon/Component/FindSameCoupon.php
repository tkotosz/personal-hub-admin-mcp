<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use App\Application\AddCoupon\Data\Coupon;
use App\Application\AddCoupon\Data\FoundCoupon;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\Coupons\CouponList;
use App\Application\Shared\Coupons\KeptCoupon;
use App\Domain\Gateway;
use App\Domain\Problem;
use DateTimeZone;

/**
 * The same coupon when Brain already has it: the same barcode (without one, the same title) valid at
 * the same time. A store may print one barcode on this month's coupon and the next one's, so the
 * barcode alone does not make them the same.
 */
final readonly class FindSameCoupon
{
    public function __construct(private CouponList $coupons, private Gateway $gateway, private DateTimeZone $zone)
    {
    }

    public function __invoke(Coupon $coupon): FoundCoupon|Problem
    {
        $coupons = $this->coupons->read(
            'FindCoupons',
            ValidDays::start($coupon->validFrom, $this->zone),
            ValidDays::end($coupon->validTo, $this->zone),
        );
        if ($coupons instanceof Problem) {
            return $coupons;
        }
        $kept = array_find($coupons, static fn(KeptCoupon $kept): bool => self::same($coupon, $kept));
        if ($kept === null) {
            return new FoundCoupon($coupon, null, true, $coupon->conditions !== null);
        }
        $where = "{$kept->id->asString()} ({$kept->title})";
        if ($kept->usedOn() !== null) {
            return new Problem('conflict', "This coupon was used on {$kept->usedOn()}: $where. Nothing was changed.");
        }
        if ($kept->validFrom !== $coupon->validFrom || $kept->validTo !== $coupon->validTo) {
            return new Problem('conflict', "Brain has this coupon with other days, {$kept->validFrom} to "
                . "{$kept->validTo}: $where. Nothing was changed. Ask the owner which days are right.");
        }

        return $this->missing($coupon, $kept);
    }

    private static function same(Coupon $coupon, KeptCoupon $kept): bool
    {
        $barcode = $coupon->properties['barcode'] ?? null;

        return $barcode === null
            ? mb_strtolower($kept->title, 'UTF-8') === mb_strtolower($coupon->title, 'UTF-8')
            : ($kept->properties['barcode'] ?? null) === $barcode;
    }

    /** What an earlier try left undone. */
    private function missing(Coupon $coupon, KeptCoupon $kept): FoundCoupon|Problem
    {
        $memory = BrainPayload::query(
            $this->gateway->execute('ReadCoupon', ['id' => $kept->id->asString()]),
            'brainMemory',
        );
        if ($memory instanceof Problem) {
            return $memory;
        }
        if (!is_array($memory['links'] ?? null) || !is_array($memory['notes'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        $linked = array_any(
            $memory['links'],
            static fn(mixed $link): bool => is_array($link) && ($link['type'] ?? null) === 'WITH'
                && ($link['outgoing'] ?? null) === true,
        );

        return new FoundCoupon($coupon, $kept, !$linked, $coupon->conditions !== null && $memory['notes'] === []);
    }
}
