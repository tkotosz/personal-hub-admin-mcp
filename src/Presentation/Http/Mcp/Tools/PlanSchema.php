<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Spots\SpotInput;
use App\Application\Shared\Trips\PlanInput;

/** The schemas the trip tools share. */
final class PlanSchema
{
    /** What the numbers and the texts of a day mean: said by every tool that gives or takes one. */
    public const string UNITS = 'Times are minutes since midnight of their day: 450 is 7:30, 1470 is 0:30 of the next '
        . 'day. Distances and climbing are meters. ' . self::WORDS;
    /** The same for the plan as a whole, which has no times. */
    public const string WORDS = 'Days are numbers, 1 is the first day of the trip, so they stay right when the trip '
        . 'moves. Rich text is plain text in which [words](https://…) is a link (http, https or tel) and **words** is '
        . 'bold: nothing else, no lists, no headings, no HTML.';

    /** How the places are written in a GPX file: said by every tool that takes one. */
    public const string GPX = 'Places are read from the file, so write each into it as a <wpt> where it really is, '
        . 'never moved onto the track, in the order they are passed, with its kind as <place:kind> in the namespace '
        . 'https://github.com/tkotosz/gpx/place/1 (the whole format: '
        . 'https://github.com/tkotosz/gpx/blob/main/docs/format.md).';

    private const string OWN = 'Only when it differs from the day\'s own.';

    /** @return array<string, mixed> */
    public static function tripId(string $description = 'The id of the trip, from list_trip_year or plan_trip.'): array
    {
        return InventorySchema::text($description);
    }

    /** @return array<string, mixed> */
    public static function dayNumber(string $description = '1 is the first day of the trip.'): array
    {
        return InventorySchema::between(1, PlanInput::MAX_DAYS) + ['description' => $description];
    }

    /** @return array<string, mixed> one of the versions of a day */
    public static function versionIndex(string $description): array
    {
        return self::whole($description);
    }

    /** @return array<string, mixed> */
    public static function meters(string $description): array
    {
        return self::whole($description);
    }

    /** @return array<string, array<string, mixed>> what a place on the way is described by, besides its name */
    public static function placeFields(): array
    {
        $text = static fn(string $description): array => ['type' => 'string', 'description' => $description];

        return [
            'kind' => InventorySchema::oneOf(PlanInput::POINT_KINDS),
            ...SpotSchema::position(),
            'note' => $text('What to know of it, in plain words.'),
            'opening' => $text('In OpenStreetMap\'s words: Mo-Fr 07:00-19:00; Sa 08:00-13:00. Only when known.'),
            'url' => $text('An http or https address.'),
            'turnoff' => InventorySchema::given([
                ...SpotSchema::position(),
                'meters' => self::whole('How far the place is from there by the way one takes, when known.'),
            ], ['latitude', 'longitude']) + ['description' => 'Where one leaves the way for it, only when that is not '
                . 'the nearest point of the way.'],
            'isElsewhere' => self::flag('True: not on the way, but to see before or after. Then it is only shown '
                . 'with a sight of its name, whose own text is what the page says of it.'),
        ];
    }

    /** @return array<string, array<string, mixed>> the plan as a whole: a text given as null is taken away */
    public static function planFields(): array
    {
        $texts = [
            'summary' => self::text('One sentence: why, or from where to where.'),
            'color' => ['type' => 'string', 'pattern' => '^#[0-9a-fA-F]{6}$', 'description' => 'Such as #45c4e6.'],
            'sleep' => self::text('How the nights are spent: Tent, Rooms.'),
            'people' => self::text('Who comes along, in words.'),
            'daysOffNote' => self::text('What to know before asking for the days off.'),
            'trailId' => self::text('The trail it is an outing on, from list_trails. Another one takes the '
                . 'stages away, unless they are given too.'),
        ];

        return InventorySchema::orNone($texts) + [
            'areDatesSettled' => self::flag('False while the dates are only a possibility.'),
            'daysOff' => self::listOf(self::dayNumber(), 'The days that need a day off work.'),
            'areDaysOffApproved' => self::flag('Only when the owner says so.'),
            'workDays' => self::listOf(self::dayNumber(), 'The days the owner works from there.'),
            'todos' => self::listOf(InventorySchema::given([
                'id' => self::text('From read_trip_plan. Left out only for a new one.'),
                'what' => self::text(),
                'note' => self::rich(),
                'due' => InventorySchema::day('The day it is due.'),
                'dueText' => self::text('How that day is said, when it is not the day itself: After 15 March.'),
                'isHard' => self::flag('True: missing it breaks the plan.'),
                'phone' => self::text(),
                'isDone' => ['type' => 'boolean'],
            ], ['what']), 'To tick one, use tick_trip_todo.'),
            'open' => self::listOf(self::note(), 'What is not settled yet, as a question, with what is known.'),
            'tickets' => self::listOf(InventorySchema::given([
                'what' => self::text(),
                'note' => self::rich(),
                'state' => self::rich('Bought, not on sale yet, pay on the spot.'),
            ], ['what'])),
            'pack' => self::listOf(self::text(), 'Only what to take besides the usual things.'),
            'weather' => self::listOf(InventorySchema::given([
                'place' => self::text(),
                'heightMeters' => ['type' => 'integer'],
                'dayAndNight' => self::text('Averages for the time of the trip: 22 / 10 °C.'),
                'coldestNight' => self::text(),
                'dryDays' => self::text(),
            ], ['place'])),
            'log' => self::listOf(InventorySchema::given([
                'day' => InventorySchema::day('When it was changed.'),
                'text' => self::text(),
            ], ['day', 'text']), 'What changed in the plan, the latest first.'),
            'ideaIds' => self::listOf(self::text(), 'The ideas it comes from, from list_spots.'),
            'stages' => self::listOf(
                InventorySchema::between(0, PlanInput::MAX_STAGE),
                'The numbers of the stages of that trail it is for, from list_trails with its trailId.',
            ),
            'otherDates' => self::otherDates(),
            'leftBehind' => self::listOf(
                self::text(),
                'Found in an older itinerary and not taken over, for the owner to go through. Take one away when they '
                    . 'said what to do with it.',
            ),
            'files' => self::listOf(InventorySchema::given([
                'name' => self::text('The line of the whole trip, Ferry ticket.'),
                'note' => self::text(),
                'fileId' => self::text('Of any file in the hub, from browse_files.'),
            ], ['name', 'fileId']), 'Files that belong to the plan as a whole, each with a '
                . 'name of its own. The GPX file of a day goes into the route of that day instead.'),
        ];
    }

    /** @return array<string, mixed> a day as it is read and saved */
    public static function day(): array
    {
        return InventorySchema::given([
            'kind' => InventorySchema::oneOf(PlanInput::DAY_KINDS),
            'title' => self::text('From where to where, or what the day is about.'),
            'brief' => self::text('A few words for the list of days: the one thing to know.'),
            'lead' => self::rich('The day in a sentence or two.'),
            'label' => self::text('Such as Stages 11 and 12.'),
            'timeZone' => self::text('The one its times are in, only when it is not the trip\'s: Europe/London.'),
            'route' => self::route(),
            'versions' => self::listOf(
                self::version(),
                'The ways the day can go, with its times: one for a day that goes one way, none for a day without '
                    . 'times. At most 10, each with a name of its own. Keep their order: other fields name them by '
                    . 'their place.',
            ),
            'chosen' => self::versionIndex('The place in versions of the one that is the plan, counted from 0. To '
                . 'only switch to another one, use choose_trip_plan_version.'),
            'timesNote' => self::rich('What to know of the times.'),
            'night' => self::night(),
            'notes' => self::listOf(self::note(), 'Good to know on the day, each with a title.'),
            'open' => self::listOf(self::text(), 'What is not settled yet.'),
            'otherWays' => self::listOf(InventorySchema::given([
                'name' => self::text(),
                'when' => self::text('When to take it: in rain, when it is late.'),
                'minutes' => self::whole('How long it takes.'),
                'route' => self::route(),
            ], ['name', 'route']), 'Shorter, longer or drier than the plan, without times. At most 20, each with a '
                . 'name of its own.'),
            'backup' => self::backup(),
            'sights' => self::listOf(InventorySchema::given([
                'name' => self::text('Its own. Keep it as it is while its picture should stay.'),
                'where' => self::text(),
                'text' => self::text(),
                'url' => InventorySchema::webAddress(),
                ...SpotSchema::position(),
                'hasNoPlace' => self::flag('True: it is nowhere in particular. Needed when it had a place and the '
                    . 'GPX files of the day have none of its name any more.'),
                'credit' => self::rich('Who took the picture.'),
            ], ['name']), 'A sight is where the place of its name is in the GPX files of the day: leave latitude and '
                . 'longitude out, or give them back as they were read.'),
        ], ['kind']);
    }

    /** @return array<string, mixed> which trip it is */
    public static function trip(): array
    {
        return InventorySchema::record(self::tripFields());
    }

    /** @return array<string, mixed> the trip with how far it goes */
    public static function measuredTrip(): array
    {
        return InventorySchema::record(self::tripFields() + self::measureFields());
    }

    /** @return array<string, mixed> a trip in the list of a year */
    public static function yearTrip(): array
    {
        $text = InventorySchema::textOrNull();
        $flag = ['type' => 'boolean'];

        return self::some(self::tripFields() + self::measureFields() + [
            'isPlanned' => $flag,
            'summary' => $text,
            'sleep' => $text,
            'people' => $text,
            'areDatesSettled' => $flag,
            'otherDates' => self::otherDates(),
            'datesOff' => InventorySchema::listOf(['type' => 'string']) + ['description' => 'Its days off work.'],
            'areDaysOffApproved' => $flag,
            'daysOffNote' => $text,
            'isOnSite' => $flag + ['description' => 'Its name, sentence, month and length are on the public site.'],
        ]);
    }

    /** @return array<string, mixed> the plan as it is given back */
    public static function plan(): array
    {
        return self::some(array_diff_key(self::planFields(), ['trailId' => true]) + [
            'trail' => InventorySchema::record([
                'id' => InventorySchema::textOrNull(),
                'name' => InventorySchema::textOrNull(),
            ]),
            'isOnSite' => self::flag('Its name, summary, month and length are on the public site.'),
        ]);
    }

    /** @return array<string, mixed> a day in the list of them */
    public static function briefDay(): array
    {
        $text = InventorySchema::textOrNull();
        $number = SpotSchema::numberOrNull();

        return self::some([
            'number' => $number,
            'date' => $text,
            'version' => $number,
            'kind' => $text,
            'title' => $text + ['description' => 'Left out: nothing is planned yet.'],
            'brief' => $text,
            'label' => $text,
            'distanceMeters' => $number,
            'climbMeters' => $number,
            'night' => $text,
            'isNightBooked' => ['type' => 'boolean'],
            'open' => InventorySchema::listOf(['type' => 'string']),
            'versions' => InventorySchema::listOf(self::some([
                'name' => $text,
                'distanceMeters' => $number,
                'climbMeters' => $number,
            ])) + ['description' => 'Without a distance: the day\'s own.'],
            'chosen' => $number,
            'adminPath' => $text,
        ]);
    }

    /** @return array<string, mixed> */
    public static function notice(): array
    {
        return InventorySchema::textOrNull() + ['description' => 'What to look after because of this change.'];
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed> a record given, without the fields nothing is known for
     */
    private static function some(array $fields): array
    {
        return ['type' => 'object', 'properties' => $fields];
    }

    /** @return array<string, array<string, mixed>> */
    private static function tripFields(): array
    {
        $text = InventorySchema::textOrNull();

        return ['id' => $text, 'name' => $text, 'from' => $text, 'to' => $text, 'adminPath' => $text];
    }

    /** @return array<string, array<string, mixed>> */
    private static function measureFields(): array
    {
        $number = SpotSchema::numberOrNull();

        return [
            'state' => InventorySchema::textOrNull() + ['description' => 'PLANNED, ONGOING or FINISHED.'],
            'rideDayCount' => $number + ['description' => 'Its days by bike: a hike has none.'],
            'distanceMeters' => $number + ['description' => 'Of all days that have a way, as each is planned.'],
            'climbMeters' => $number,
        ];
    }

    /** @return array<string, mixed> one way the day can go */
    private static function version(): array
    {
        return InventorySchema::given([
            'name' => self::text('What tells it from the others: Sleep by the lake, Short way in rain.'),
            'times' => self::listOf(self::time(), 'In their order. At least the start and the arrival.'),
            'endsThere' => self::flag('The last time is the arrival at the place for the night.'),
            'title' => self::text(self::OWN),
            'timesNote' => self::rich(self::OWN),
            'route' => self::route() + ['description' => self::OWN],
            'night' => self::night() + ['description' => self::OWN],
            'goesWith' => self::listOf(InventorySchema::given([
                'day' => self::dayNumber(),
                'version' => self::whole('The place in the versions of that day, counted from 0.'),
            ], ['day', 'version']), 'What is chosen on other days together with it.'),
        ], ['name']);
    }

    /** @return array<string, mixed> */
    private static function time(): array
    {
        return InventorySchema::given([
            'at' => self::whole('Minutes since midnight.'),
            'kind' => InventorySchema::oneOf(PlanInput::TIME_KINDS) + [
                'default' => 'MOVING',
                'description' => 'MOVING: later when the day runs late. FIXED: a ferry, a train, which does not wait. '
                    . 'CLOSES, OPENS: a road or a place. AIM: something to aim for, such as over the top by noon.',
            ],
            'what' => self::text(),
            'note' => self::text(),
            'stay' => self::text('How long one stays: 2.5 h.'),
            'alongMeters' => self::whole('Where on the way of the day it is.'),
            'beThereBy' => self::whole('For a FIXED one, minutes since midnight: when to be there, such as the end of '
                . 'check-in.'),
            'wayMinutes' => self::whole('For a FIXED one: how long the way there is. The app works out when to leave.'),
            'leaveFrom' => self::whole('The place in times one leaves from for it, counted from 0.'),
            'readyAt' => self::whole('Minutes since midnight: when one is ready to go, if that is no place in times.'),
            'isRestOfRide' => self::flag('True: the way there is the rest of the ride, worked out from where one is.'),
            'arrivesAt' => self::whole('Minutes since midnight: when the ferry or the train arrives.'),
            'why' => self::text('Why to be there that early.'),
            'ifMissed' => self::text('What to do when it was missed.'),
            'phone' => self::text('Whom to call about it.'),
            'source' => self::text('Where the time is from, while nobody confirmed it. Left out: it is confirmed.'),
            'doubt' => self::text('What speaks against it.'),
            'opensAt' => self::whole('For OPENS, minutes since midnight: when it does.'),
        ], ['at', 'what']);
    }

    /** @return array<string, mixed> */
    private static function route(): array
    {
        return InventorySchema::given([
            'distanceMeters' => ['type' => 'number', 'minimum' => 0, 'description' => 'Needed for a way without a '
                . 'line. Left out: that of its line. Leave it and climbMeters out with a new fileId.'],
            'climbMeters' => self::whole('As distanceMeters.'),
            'fileName' => self::text('The name of its GPX file.'),
            'fileId' => self::text('Its GPX file, for the bike computer or the phone: in the hub\'s folder trips/, '
                . 'with a height at every point, from move_file or browse_files. A new one draws the way; left out, '
                . 'the one there stays.'),
            'unpaved' => self::listOf(InventorySchema::given([
                'fromMeters' => self::whole(),
                'toMeters' => self::whole(),
            ], ['fromMeters', 'toMeters'])),
            'facts' => self::listOf(InventorySchema::given([
                'name' => self::text('Highest point.'),
                'value' => self::text('1,240 m.'),
            ], ['name', 'value'])),
            'towns' => self::listOf(InventorySchema::given([
                'alongMeters' => self::whole(),
                'name' => self::text(),
            ], ['alongMeters', 'name'])),
            'points' => self::listOf(InventorySchema::given([
                'alongMeters' => self::whole(),
                'kind' => InventorySchema::oneOf(PlanInput::POINT_KINDS),
                'name' => self::text(),
                ...SpotSchema::position(),
                'offMeters' => self::whole('How far off the way it is.'),
                'opening' => self::text('In OpenStreetMap\'s words: Mo-Fr 07:00-19:00; Sa 08:00-13:00. Only when '
                    . 'known.'),
                'note' => self::text(),
                'url' => InventorySchema::webAddress(),
            ], ['alongMeters', 'kind', 'name', 'latitude', 'longitude']), 'Water, food and the like along the '
                . 'way, from its GPX file: change_trip_plan_places changes them. Only a way without a file that says '
                . 'where its places are can be given others here.'),
        ], []);
    }

    /** @return array<string, mixed> */
    private static function night(): array
    {
        return InventorySchema::given([
            'name' => self::text(),
            'text' => self::rich(),
            'url' => InventorySchema::webAddress(),
            'phone' => self::text(),
            'season' => self::text('When it is open: late March to 1 November.'),
            'isBooked' => ['type' => 'boolean'],
        ], ['name']);
    }

    /** @return array<string, mixed> */
    private static function backup(): array
    {
        return InventorySchema::given([
            'title' => self::text('No boat: around by road.'),
            'text' => self::text(),
            'steps' => self::listOf(InventorySchema::given([
                'what' => self::text(),
                'note' => self::text(),
                'length' => self::text('12 km, 50 min.'),
            ], ['what'])),
            'legs' => self::listOf(InventorySchema::given([
                'minutes' => self::whole('How long it takes.'),
                'rideMeters' => self::whole(),
                'to' => self::text(),
                'ferry' => self::text(),
                'everyMinutes' => self::whole(),
                'departures' => self::listOf(self::whole('Minutes since midnight.')),
            ], ['minutes']), 'The same way, to work out from any minute: each a ride (rideMeters, to) or a ferry '
                . '(ferry, with its departures, or everyMinutes when it goes about that often).'),
            'note' => self::text(),
            'tooLate' => self::text('What to do when the last ferry is gone.'),
        ], ['title']) + ['description' => 'What to do when the plan falls through.'];
    }

    /** @return array<string, mixed> */
    private static function otherDates(): array
    {
        return self::listOf(InventorySchema::given([
            'from' => InventorySchema::day('Its first day.'),
            'to' => InventorySchema::day('Its last day.'),
            'note' => self::text('If the weather is bad.'),
        ], ['from', 'to']), 'When the trip could be instead. To take one, give it as from '
            . 'and to, and here the old dates in its place, if they are still possible.');
    }

    /** @return array<string, mixed> what it is, and more on it */
    private static function note(): array
    {
        return InventorySchema::given(['what' => self::rich(), 'note' => self::rich()], ['what']);
    }

    /**
     * @param array<string, mixed> $items
     * @return array<string, mixed>
     */
    private static function listOf(array $items, string $description = ''): array
    {
        return InventorySchema::listOf($items) + ($description === '' ? [] : ['description' => $description]);
    }

    /** @return array<string, mixed> how long it may be is for the service to say */
    private static function text(string $description = ''): array
    {
        return ['type' => 'string', 'minLength' => 1] + ($description === '' ? [] : ['description' => $description]);
    }

    /** @return array<string, mixed> */
    private static function rich(string $description = ''): array
    {
        return self::text(ltrim("$description Rich text."));
    }

    /** @return array<string, mixed> */
    private static function flag(string $description): array
    {
        return ['type' => 'boolean', 'description' => $description];
    }

    /** @return array<string, mixed> */
    private static function whole(string $description = ''): array
    {
        return InventorySchema::between(0, PlanInput::MAX_NUMBER)
            + ($description === '' ? [] : ['description' => $description]);
    }
}
