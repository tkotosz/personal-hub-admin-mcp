<?php

declare(strict_types=1);

namespace App\Application\SaveTripPlanDay\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Input;
use App\Domain\Problem;

/** Which day, the version it was read with, and the day as it should be. */
final readonly class CheckDay
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'dayNumber' => PlanInput::dayNumber(),
            'version' => PlanInput::counted(),
            'day' => static fn(mixed $day, string $name): array|Problem => is_array($day) && isset($day['kind'])
                ? PlanRows::known($day)
                : new Problem('invalid_input', "$name needs at least its kind."),
        ], ['tripId', 'dayNumber', 'version', 'day']);

        return $given instanceof Problem ? $given : new Input(['input' => [
            'tripId' => $given['tripId'],
            'number' => $given['dayNumber'],
            'version' => $given['version'],
            'day' => $given['day'],
        ]]);
    }
}
