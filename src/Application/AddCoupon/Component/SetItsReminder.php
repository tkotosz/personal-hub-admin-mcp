<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use App\Application\AddCoupon\Data\SavedCoupon;
use App\Application\Shared\Applied;
use App\Application\Shared\Coupons\CouponReminder;
use App\Application\Shared\Coupons\KeptCoupon;
use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Application\Shared\SaveReminder;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use DateTimeZone;

/**
 * The coupon's one reminder, by its key: a reminder it already has stays as it is. Until a till has
 * taken the barcode from the phone (`paper_only` is false), the alert says to take the paper.
 */
final readonly class SetItsReminder
{
    public function __construct(private Gateway $gateway, private DateTimeZone $zone)
    {
    }

    public function __invoke(SavedCoupon $coupon): Reply|Problem
    {
        $variables = [
            'definition' => CouponReminder::definition(
                $coupon->id,
                $coupon->title,
                $coupon->validFrom,
                $coupon->validTo,
                ($coupon->properties['paper_only'] ?? null) !== false,
                $this->zone,
            ),
            'key' => KeptCoupon::reminderKey($coupon->id),
        ];
        $field = 'createAutomationReminder';
        $reminder = SaveReminder::record($this->gateway->execute('SetCouponReminder', $variables), $field);
        if ($reminder instanceof Problem) {
            $step = new MemoryStep('SetCouponReminder', $field, $variables, 'set its reminder');
            $stopped = RunSteps::stopped($reminder, $step, $coupon->done, 0);

            return new Problem($stopped->kind, $stopped->message . SaveCoupon::AGAIN);
        }

        return new Reply([
            'couponId' => $coupon->id->asString(),
            'title' => $coupon->title,
            'validFrom' => $coupon->validFrom,
            'validTo' => $coupon->validTo,
            'alreadyThere' => $coupon->alreadyThere,
            'adminPath' => KeptCoupon::page($coupon->id),
            'alertDays' => CouponReminder::days($coupon->validFrom, $coupon->validTo),
            'reminder' => [
                'id' => $reminder['id'] ?? null,
                'status' => $reminder['status'] ?? null,
                'nextAlert' => $reminder['nextAlert'] ?? null,
            ],
            'steps' => array_map(
                static fn(Applied $applied): array => ['what' => $applied->what, 'actionId' => $applied->actionId],
                $coupon->done,
            ),
        ]);
    }
}
