<?php

declare(strict_types=1);

namespace App\Application\UseCoupon\Component;

use App\Application\Shared\LocalDate;
use App\Application\UseCoupon\Data\CouponUse;
use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/** Today unless a day is given; a day still to come is refused. */
final readonly class CheckUse
{
    public function __construct(private ClockInterface $clock, private DateTimeZone $zone)
    {
    }

    public function __invoke(Input $input): CouponUse|Problem
    {
        $id = BrainMemoryId::from($input->data['couponId'] ?? null);
        if ($id instanceof Problem) {
            return $id;
        }
        $today = $this->clock->now()->setTimezone($this->zone)->format('Y-m-d');
        $day = $input->data['usedOn'] ?? $today;
        if (!LocalDate::valid($day) || $day > $today) {
            return new Problem('invalid_input', 'usedOn must be a day as YYYY-MM-DD, today at the latest.');
        }

        return new CouponUse($id, $day);
    }
}
