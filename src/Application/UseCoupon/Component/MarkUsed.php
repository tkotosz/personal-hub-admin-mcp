<?php

declare(strict_types=1);

namespace App\Application\UseCoupon\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Application\UseCoupon\Data\CouponUse;
use App\Application\UseCoupon\Data\UsedCoupon;
use App\Domain\Gateway;
use App\Domain\Problem;

/** Writes the day on the coupon, beside its other properties; a coupon already used keeps its day. */
final readonly class MarkUsed
{
    public function __construct(private Gateway $gateway, private RunSteps $steps)
    {
    }

    public function __invoke(CouponUse $use): UsedCoupon|Problem
    {
        $id = $use->id->asString();
        $result = $this->gateway->execute('ReadCoupon', ['id' => $id]);
        if ($result instanceof Problem) {
            return $result;
        }
        $memory = $result->data['brainMemory'] ?? null;
        if (!is_array($memory) || ($memory['deletedAt'] ?? null) !== null || ($memory['kind'] ?? null) !== 'COUPON') {
            return new Problem('not_found', 'There is no such coupon. Find it with list_coupons.');
        }
        $title = $memory['title'] ?? null;
        $properties = $memory['properties'] ?? null;
        // the properties are replaced as a whole: without them the barcode would be lost
        if (!is_string($title) || !is_array($properties)) {
            return BrainPayload::unconfirmed(false);
        }
        $usedOn = $properties['used_on'] ?? null;
        if (is_string($usedOn)) {
            return new UsedCoupon($use->id, $title, $usedOn, null);
        }
        $applied = $this->steps->once(new MemoryStep(
            'UseCoupon',
            'changeBrainMemory',
            ['memoryId' => $id, 'properties' => ['used_on' => $use->day] + $properties, 'reason' => 'used the coupon'],
            'marked it used',
        ));

        return $applied instanceof Problem
            ? $applied
            : new UsedCoupon($use->id, $title, $use->day, $applied->actionId);
    }
}
