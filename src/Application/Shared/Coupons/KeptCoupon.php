<?php

declare(strict_types=1);

namespace App\Application\Shared\Coupons;

use App\Domain\BrainMemoryId;
use App\Domain\Problem;
use DateTimeZone;
use Safe\DateTimeImmutable;

/** A coupon as Brain lists it: its days in the owner's time zone, null when it has none. */
final readonly class KeptCoupon
{
    /** @param array<string, mixed> $properties */
    private function __construct(
        public BrainMemoryId $id,
        public string $title,
        public ?string $validFrom,
        public ?string $validTo,
        public array $properties,
    ) {
    }

    /** A row of `brainMemories`; null when it is not one. */
    public static function from(mixed $row, DateTimeZone $zone): ?self
    {
        $id = BrainMemoryId::from(is_array($row) ? $row['id'] ?? null : null);
        if (!is_array($row) || $id instanceof Problem || !is_string($row['title'] ?? null)) {
            return null;
        }
        $properties = $row['properties'] ?? null;
        /** @var array<string, mixed> $properties */
        $properties = is_array($properties) ? $properties : [];

        return new self(
            $id,
            $row['title'],
            self::day($row['happenedFrom'] ?? null, $zone),
            self::day($row['happenedTo'] ?? null, $zone),
            $properties,
        );
    }

    /** The day it was used; null while it was not. */
    public function usedOn(): ?string
    {
        $day = $this->properties['used_on'] ?? null;

        return is_string($day) ? $day : null;
    }

    /** Its page in the admin app. */
    public static function page(BrainMemoryId $id): string
    {
        return '/coupons/' . substr($id->asString(), strlen('owner/'));
    }

    /** The key of its reminder: one per coupon. */
    public static function reminderKey(BrainMemoryId $id): string
    {
        return 'coupon:' . $id->asString();
    }

    private static function day(mixed $moment, DateTimeZone $zone): ?string
    {
        return is_string($moment)
            ? new DateTimeImmutable($moment)->setTimezone($zone)->format('Y-m-d')
            : null;
    }
}
