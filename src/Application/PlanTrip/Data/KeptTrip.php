<?php

declare(strict_types=1);

namespace App\Application\PlanTrip\Data;

/** A trip that is there, and what is still to be saved of its plan. */
final readonly class KeptTrip
{
    /**
     * @param array<mixed>|null $trip as it was saved just now, null when nothing of it was given
     * @param string $done what was saved already, said when the plan is refused
     * @param array<string, mixed> $plan
     */
    public function __construct(
        public string $tripId,
        public ?array $trip,
        public string $done,
        public array $plan,
        public ?string $notice,
    ) {
    }
}
