<?php

declare(strict_types=1);

namespace App\Application\ChangeTripPlanPlaces\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Input;
use App\Domain\Problem;

/** Which way of which day, the version it was read with, and at least one place to add, change or remove. */
final readonly class CheckPlaces
{
    private const array LISTS = ['add', 'change', 'remove'];

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'dayNumber' => PlanInput::dayNumber(),
            'version' => PlanInput::counted(),
            'versionIndex' => PlanInput::counted(),
            'otherWayIndex' => PlanInput::counted(),
        ] + array_fill_keys(self::LISTS, self::places(...)), ['tripId', 'dayNumber', 'version']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (isset($given['versionIndex'], $given['otherWayIndex'])) {
            return new Problem('invalid_input', 'Give versionIndex or otherWayIndex, not both: it is one way.');
        }
        $places = array_intersect_key($given, array_flip(self::LISTS));

        return array_all($places, static fn(mixed $of): bool => $of === [])
            ? new Problem('invalid_input', 'Give at least one place to add, change or remove.')
            : new Input(['input' => [
                'tripId' => $given['tripId'],
                'number' => $given['dayNumber'],
                'version' => $given['version'],
                'ofVersion' => $given['versionIndex'] ?? null,
                'ofOtherWay' => $given['otherWayIndex'] ?? null,
            ] + $places]);
    }

    /** @return array<mixed>|Problem */
    private static function places(mixed $value, string $name): array|Problem
    {
        $isList = is_array($value) && array_is_list($value)
            && array_all($value, static fn(mixed $place): bool => is_array($place));

        return $isList
            ? PlanRows::known($value)
            : new Problem('invalid_input', "$name must be a list of places.");
    }
}
