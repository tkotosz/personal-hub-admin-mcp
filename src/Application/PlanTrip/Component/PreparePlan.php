<?php

declare(strict_types=1);

namespace App\Application\PlanTrip\Component;

use App\Application\PlanTrip\Data\PlannedTrip;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Input;
use App\Domain\Problem;

/** What is given, told apart: what the trip itself has, and what its plan has. A new trip needs a name and dates. */
final readonly class PreparePlan
{
    /** What of its plan a trip is made with. */
    private const array MADE_WITH = ['ideaIds' => true, 'areDatesSettled' => true];

    public function __invoke(Input $input): PlannedTrip|Problem
    {
        $id = InventoryInput::given($input->data, ['tripId' => PlanInput::id()]);
        if ($id instanceof Problem) {
            return $id;
        }
        $tripId = $id['tripId'] ?? null;
        $trip = InventoryInput::given($input->data, [
            'name' => InventoryInput::text(PlanInput::MAX_NAME),
            'from' => InventoryInput::day(...),
            'to' => InventoryInput::day(...),
            'timeZone' => PlanInput::id(),
        ], $tripId === null ? ['name', 'from', 'to', 'timeZone'] : []);
        if ($trip instanceof Problem) {
            return $trip;
        }
        // a text given as null is taken away, so null is kept here
        $plan = array_map(
            static fn(mixed $value): mixed => is_array($value) ? PlanRows::known($value) : $value,
            array_intersect_key($input->data, array_flip(PlanInput::PLAN_FIELDS)),
        );
        if (!is_string($tripId)) {
            return new PlannedTrip(
                null,
                $trip + array_intersect_key($plan, self::MADE_WITH),
                array_diff_key($plan, self::MADE_WITH),
            );
        }

        return $trip === [] && $plan === []
            ? new Problem('invalid_input', 'Give at least one field to change.')
            : new PlannedTrip($tripId, $trip, $plan);
    }
}
