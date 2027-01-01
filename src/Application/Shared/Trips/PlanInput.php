<?php

declare(strict_types=1);

namespace App\Application\Shared\Trips;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;

/**
 * What the trip tools are given, checked before anything is sent to the trips service. What is inside a day or a
 * plan is checked by the tool's own schema, which refuses a field it does not know, and by the service.
 */
final readonly class PlanInput
{
    public const array DAY_KINDS = ['RIDE', 'HIKE', 'TRAVEL', 'REST', 'WORK'];
    public const array TIME_KINDS = ['MOVING', 'FIXED', 'CLOSES', 'OPENS', 'AIM'];
    public const array POINT_KINDS = [
        'WATER', 'BAKERY', 'SHOP', 'CAMP', 'SIGHT', 'SWIM', 'BIKE', 'FERRY', 'TUNNEL', 'STAMP', 'SHELTER', 'WARNING',
        'PARKING', 'FOOD', 'VIEW',
    ];
    /** What a plan has as a whole. Whether the public site names the trip is not here: the owner says so in Admin. */
    public const array PLAN_FIELDS = [
        'summary', 'color', 'sleep', 'people', 'areDatesSettled', 'daysOff', 'areDaysOffApproved', 'daysOffNote',
        'workDays', 'todos', 'open', 'tickets', 'pack', 'weather', 'log', 'ideaIds', 'trailId', 'stages',
        'otherDates', 'leftBehind', 'files',
    ];
    /** The most days a trip has. */
    public const int MAX_DAYS = 60;
    public const int MAX_NAME = 120;
    public const int FIRST_YEAR = 2000;
    public const int LAST_YEAR = 2100;
    public const int MAX_STAGE = 10_000;
    /** The largest whole number the API takes. */
    public const int MAX_NUMBER = 2_147_483_647;

    /** @return callable(mixed, string): (string|Problem) */
    public static function id(): callable
    {
        return InventoryInput::text(InventoryInput::MAX_TEXT);
    }

    /** @return callable(mixed, string): (int|Problem) the number of a day: 1 is the first one of the trip */
    public static function dayNumber(): callable
    {
        return InventoryInput::between(1, self::MAX_DAYS);
    }

    /** @return callable(mixed, string): (int|Problem) a day's version, or the place of one of its ways */
    public static function counted(): callable
    {
        return InventoryInput::between(0, self::MAX_NUMBER);
    }
}
