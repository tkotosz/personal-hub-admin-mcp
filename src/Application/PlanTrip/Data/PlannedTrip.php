<?php

declare(strict_types=1);

namespace App\Application\PlanTrip\Data;

/** What one call gives of a trip, by the two changes it takes. */
final readonly class PlannedTrip
{
    /**
     * @param string|null $tripId null for a new trip
     * @param array<string, mixed> $trip its name, dates and time zone, as far as they are given
     * @param array<string, mixed> $plan what is given of its plan
     */
    public function __construct(public ?string $tripId, public array $trip, public array $plan)
    {
    }
}
