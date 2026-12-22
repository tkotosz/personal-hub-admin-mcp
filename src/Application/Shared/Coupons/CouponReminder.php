<?php

declare(strict_types=1);

namespace App\Application\Shared\Coupons;

use App\Domain\BrainMemoryId;
use DateTimeZone;
use Safe\DateTimeImmutable;

/**
 * A coupon's reminder: one, on its last valid day, that alerts at 09:00 when a coupon is likely to be
 * used: on the first valid day, every Saturday while it is valid (the big shop), two days before the
 * end and on the last day. Two of these on one day are one alert. Done answers one alert and the
 * reminder closes by itself after the last day.
 */
final readonly class CouponReminder
{
    private const string AT = '09:00';
    private const string SATURDAY = '6';

    /** What automations takes: at most 50 alerts, at most a year ahead. */
    private const int MOST_ALERTS = 50;
    private const int MOST_DAYS = 365;
    private const int MAX_TITLE = 100;

    private const string PAPER = ' (take the paper)';

    private function __construct()
    {
    }

    /** @return array<string, mixed> */
    public static function definition(
        BrainMemoryId $id,
        string $title,
        string $validFrom,
        string $validTo,
        bool $takeThePaper,
        DateTimeZone $zone,
    ): array {
        return [
            'title' => self::title($title, $takeThePaper ? self::PAPER : ''),
            'date' => $validTo,
            'zone' => $zone->getName(),
            'type' => 'event',
            'steps' => array_map(
                static fn(int $days): array => ['days' => $days, 'at' => self::AT],
                self::daysBefore($validFrom, $validTo),
            ),
            'closesItself' => true,
            'context' => 'brain:' . $id->asString(),
            'link' => KeptCoupon::page($id),
        ];
    }

    /** @return list<string> the days it alerts, the first one first */
    public static function days(string $validFrom, string $validTo): array
    {
        $last = new DateTimeImmutable("$validTo UTC");

        return array_map(
            static fn(int $days): string => $last->modify("-$days days")->format('Y-m-d'),
            self::daysBefore($validFrom, $validTo),
        );
    }

    /** @return list<int> how many days before the last one, the most first */
    private static function daysBefore(string $validFrom, string $validTo): array
    {
        $last = new DateTimeImmutable("$validTo UTC");
        $length = (int)new DateTimeImmutable("$validFrom UTC")->diff($last)->days;
        $days = [];
        for ($before = min($length, self::MOST_DAYS); $before >= 0; --$before) {
            if (
                in_array($before, [$length, 2, 0], true)
                || $last->modify("-$before days")->format('N') === self::SATURDAY
            ) {
                $days[] = $before;
            }
        }

        return array_slice($days, -self::MOST_ALERTS);
    }

    private static function title(string $title, string $ending): string
    {
        $whole = "Coupon: $title";
        $room = self::MAX_TITLE - mb_strlen($ending, 'UTF-8');

        return (mb_strlen($whole, 'UTF-8') > $room ? mb_substr($whole, 0, $room - 1, 'UTF-8') . '…' : $whole) . $ending;
    }
}
