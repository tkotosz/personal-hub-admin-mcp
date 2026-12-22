<?php

declare(strict_types=1);

namespace App\Application\UseCoupon\Component;

use App\Application\Shared\Coupons\KeptCoupon;
use App\Application\Shared\SaveReminder;
use App\Application\UseCoupon\Data\UsedCoupon;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

/** No more alerts, and one that is out goes away; a coupon without a reminder has none to withdraw. */
final readonly class WithdrawItsReminder
{
    /** A reminder is set at revision 0 and withdrawn at 1: doing it again changes nothing. */
    private const int WITHDRAWN = 1;

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(UsedCoupon $coupon): Reply|Problem
    {
        $field = 'withdrawAutomationReminder';
        $result = $this->gateway->execute('WithdrawCouponReminder', [
            'key' => KeptCoupon::reminderKey($coupon->id),
            'sourceRevision' => self::WITHDRAWN,
        ]);
        $none = $result instanceof Reply && self::hasNoReminder($result->data[$field] ?? null);
        if (!$none) {
            $reminder = SaveReminder::record($result, $field);
            if ($reminder instanceof Problem) {
                return new Problem($reminder->kind, "The coupon is marked used on {$coupon->day}, but its reminder "
                    . 'could not be withdrawn, so it may still alert. ' . $reminder->message
                    . ' Using the same coupon again is safe.');
            }
        }

        return new Reply([
            'couponId' => $coupon->id->asString(),
            'title' => $coupon->title,
            'usedOn' => $coupon->day,
            'adminPath' => KeptCoupon::page($coupon->id),
            'actionId' => $coupon->actionId,
            'reminderWithdrawn' => !$none,
        ]);
    }

    /** Automations' answer when there is no reminder of that key. */
    private static function hasNoReminder(mixed $payload): bool
    {
        $error = is_array($payload) && is_array($payload['userErrors'] ?? null)
            ? $payload['userErrors'][0] ?? null
            : null;

        return is_array($error) && ($error['path'] ?? null) === ['sourceRevision'];
    }
}
