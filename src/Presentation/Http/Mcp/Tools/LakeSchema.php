<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

/** The schemas the tools for lakes share. */
final class LakeSchema
{
    /** @return array<string, mixed> */
    public static function lakeId(string $description = 'The id of the lake, from list_lakes.'): array
    {
        return InventorySchema::text($description);
    }

    /** @return array<string, mixed> a text that null takes away */
    public static function textOrNone(string $description): array
    {
        return InventorySchema::orNull(InventorySchema::text($description));
    }

    /** @return array<string, mixed> a lake in the list */
    public static function short(): array
    {
        return InventorySchema::record(self::fields());
    }

    /** @return array<string, mixed> a lake with its laps */
    public static function whole(): array
    {
        return InventorySchema::record(self::fields() + [
            'laps' => InventorySchema::listOf(self::lap()) + ['description' => 'The first one first.'],
            'leftOut' => InventorySchema::listOf(self::lap())
                + ['description' => 'What the owner said was no lap: not in sums.'],
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private static function fields(): array
    {
        $text = InventorySchema::textOrNull();

        return [
            'id' => $text,
            'name' => $text,
            'loopMeters' => SpotSchema::numberOrNull() + ['description' => 'How long the way around is said to be.'],
            'timeZone' => $text,
            'text' => $text + ['description' => 'The line on its card and its page.'],
            'hasPage' => self::flag('It has a page and a card of its own, called Around and its name.'),
            'isOnSite' => self::flag('That page is on the owner\'s public site.'),
            'spotId' => $text + ['description' => 'The place to visit it is: an id of list_spots.'],
            'adminPath' => $text,
            'sums' => self::sums(),
        ];
    }

    /** @return array<string, mixed> */
    private static function sums(): array
    {
        $text = InventorySchema::textOrNull();
        $number = InventorySchema::numberOrNull();
        $meters = SpotSchema::numberOrNull();

        return InventorySchema::record([
            'count' => $number + ['description' => 'How often around. 0: still to ride.'],
            'distanceMeters' => $meters,
            'durationSeconds' => $number,
            'fastestSeconds' => $number + ['description' => 'Null when no lap of one day may be the fastest.'],
            'elevationGainMeters' => $meters + ['description' => 'Of the fastest lap; without one, of the last.'],
            'firstFrom' => $text + ['description' => 'The first day of the first lap.'],
            'firstTo' => $text + ['description' => 'The last day of the first lap.'],
            'lastTo' => $text + ['description' => 'The last day of the last lap.'],
            'rideMeters' => $meters + ['description' => 'How long the last ride was, when every lap was only a part of '
                . 'a longer one.'],
        ]);
    }

    /** @return array<string, mixed> */
    private static function lap(): array
    {
        $text = InventorySchema::textOrNull();
        $meters = SpotSchema::numberOrNull();

        return InventorySchema::record([
            'id' => $text,
            'name' => $text + ['description' => 'Its title, else the name of its first ride.'],
            'title' => $text + ['description' => 'Null when it was given none.'],
            'from' => $text,
            'to' => $text,
            'dayCount' => InventorySchema::numberOrNull() + ['description' => 'The days with a ride.'],
            'activityIds' => InventorySchema::listOf(['type' => 'string'])
                + ['description' => 'Its rides in their order.'],
            'distanceMeters' => $meters,
            'durationSeconds' => InventorySchema::numberOrNull(),
            'elevationGainMeters' => $meters,
            'rideMeters' => $meters + ['description' => 'How long the whole ride was, when the lap was a part of it: '
                . 'then its time and climbing are only about.'],
            'isFastest' => self::flag('The fastest of all laps that may be.'),
            'notFastestBecause' => $text + ['description' => 'Why it does not count as the fastest.'],
            'isByHand' => self::flag('The hub did not find it, it was added.'),
            'isOffSite' => self::flag('It is not on the public site: one of its rides is kept off it, or it was a part '
                . 'of a longer ride that the hub cannot find in it with the shape and loopMeters the lake has now. '
                . 'Then its numbers are those of the whole ride.'),
        ]);
    }

    /** @return array<string, mixed> */
    private static function flag(string $description): array
    {
        return ['type' => ['boolean', 'null'], 'description' => $description];
    }
}
