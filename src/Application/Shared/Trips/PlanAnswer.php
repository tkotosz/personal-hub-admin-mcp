<?php

declare(strict_types=1);

namespace App\Application\Shared\Trips;

use App\Application\Shared\ServiceAnswer;
use App\Domain\Problem;
use App\Domain\Reply;

/** How the trips service's answers are read: a refusal says where in the plan it is, and what to do next. */
final readonly class PlanAnswer
{
    /** The hub does not know which calendar entries and reminders were made for a trip. */
    public const string MAY_NOT_FIT = 'Calendar entries and reminders made for this trip may no longer fit. Look for '
        . 'them and tell the owner which ones to change.';

    public static function trips(): ServiceAnswer
    {
        return new ServiceAnswer('trips', 'Look with list_trip_year and read_trip_plan before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find the current ID: of a trip with list_trip_year, of a trail and '
                . 'the numbers of its stages with list_trails, of a to-do with read_trip_plan, of a file with '
                . 'browse_files. Of a day or a version, read its number or place again with read_trip_plan.'],
            'CHANGED' => ['conflict', 'The day was changed since it was read. Read it again with read_trip_plan and '
                . 'make the change in what it is now, with its new version.'],
            'TWICE' => ['invalid_input', 'Give each one in that list a name of its own, and a new to-do no id.'],
            'FROM_FILE' => ['invalid_input', 'Leave them out. To add, change or remove a place, use '
                . 'change_trip_plan_places.'],
            'NO_FILE' => ['invalid_input', 'Make one with its places in it, put it into trips/ and give its fileId to '
                . 'draw_trip_plan_day.'],
            'SIGHT_LOST' => ['invalid_input', 'Keep the place, or first save the day with hasNoPlace on that sight, or '
                . 'without the sight.'],
            'NOT_READABLE' => ['invalid_input', 'Move the file into trips/ with move_file, then try again.'],
            'UNAVAILABLE' => ['unavailable', 'Try again shortly.'],
        ], saysWhere: true);
    }

    /**
     * The plan after one of its days was changed: the trip, and that day in short.
     *
     * @return array{trip: array<string, mixed>, day: array<string, mixed>}|Problem
     */
    public static function changedDay(Reply|Problem $result, string $field, int $number): array|Problem
    {
        $plan = self::trips()->changed($result, $field, 'plan');
        if ($plan instanceof Problem) {
            return $plan;
        }
        $day = array_find(PlanRows::days($plan), static fn(array $day): bool => $day['number'] === $number);

        return $day === null || !is_array($plan['trip'] ?? null)
            ? self::trips()->uncertain()
            : ['trip' => PlanRows::trip($plan['trip']), 'day' => $day];
    }
}
