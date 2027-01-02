<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\Shared\Trips\PlanAnswer;
use App\Domain\Reply;

/** A planned trip as the trips service answers it in the scenarios, and as the tools give it: all made up. */
final class PlanReplies
{
    /** The request in words, as its operation and its field. */
    public const array REQUESTS = [
        'make the trip' => ['CreateTrip', 'createTrip'],
        'change the trip' => ['ChangeTrip', 'changeTrip'],
        'change the plan' => ['PlanTrip', 'changeTripPlan'],
        'save the day' => ['SaveTripPlanDay', 'saveTripPlanDay'],
        'draw the day' => ['DrawTripPlanDay', 'drawTripPlanDay'],
        'change the places' => ['ChangeTripPlanPlaces', 'changeTripPlanPlaces'],
        'tick the to-do' => ['TickTripTodo', 'tickTripTodo'],
        'choose the version' => ['ChooseTripPlanVersion', 'choosePlanVersion'],
        'save the lake' => ['SaveLake', 'saveLake'],
        'add the lap' => ['AddLap', 'addLap'],
        'change the lap' => ['ChangeLap', 'changeLap'],
    ];

    public const string NOTICE = PlanAnswer::MAY_NOT_FIT;

    public const array TRIP = [
        'id' => 'trip/1', 'name' => 'Lantern Coast', 'from' => '2027-04-30', 'to' => '2027-05-02',
    ];
    public const array TRIP_SHOWN = self::TRIP + ['adminPath' => '/trips/trip%2F1'];

    private const array MEASURES = [
        'state' => 'PLANNED', 'rideDayCount' => 2, 'distanceMeters' => 131000.5, 'climbMeters' => 1240,
    ];
    public const array MEASURED = self::TRIP_SHOWN + self::MEASURES;

    private const array TICKETS = [
        'id' => 'todo-1', 'what' => 'Buy the ferry tickets', 'note' => null, 'due' => '2027-02-01', 'dueText' => null,
        'isHard' => true, 'phone' => '+00 555 0101', 'isDone' => false,
    ];
    private const array BED = [
        'id' => 'todo-2', 'what' => 'Book the bed', 'note' => 'At the [inn](https://inn.example)', 'due' => null,
        'dueText' => 'Before spring', 'isHard' => false, 'phone' => null, 'isDone' => false,
    ];
    private const array DAYS_OFF = [
        'id' => 'todo-3', 'what' => 'Ask for the days off', 'note' => null, 'due' => '2027-01-10', 'dueText' => null,
        'isHard' => false, 'phone' => null, 'isDone' => true,
    ];

    public const array TICKETS_SHOWN = [
        'id' => 'todo-1', 'what' => 'Buy the ferry tickets', 'due' => '2027-02-01', 'isHard' => true,
        'phone' => '+00 555 0101', 'isDone' => false,
    ];
    public const array BED_SHOWN = [
        'id' => 'todo-2', 'what' => 'Book the bed', 'note' => 'At the [inn](https://inn.example)',
        'dueText' => 'Before spring', 'isHard' => false, 'isDone' => false,
    ];
    public const array DAYS_OFF_SHOWN = [
        'id' => 'todo-3', 'what' => 'Ask for the days off', 'due' => '2027-01-10', 'isHard' => false, 'isDone' => true,
    ];

    private const array HEAD = [
        'summary' => 'Along the coast by bike.', 'color' => null, 'sleep' => 'Rooms', 'people' => null,
        'areDatesSettled' => true, 'daysOff' => [1, 3], 'areDaysOffApproved' => false, 'daysOffNote' => null,
        'workDays' => [], 'stages' => [3, 4], 'pack' => ['Swimsuit'], 'leftBehind' => [], 'isOnSite' => false,
        'todos' => [self::TICKETS, self::BED, self::DAYS_OFF],
        'open' => [['what' => 'Is the coast road open?', 'note' => null]],
        'tickets' => [], 'weather' => [], 'log' => [['day' => '2027-01-02', 'text' => 'Made.']],
    ];

    public const array LATER = ['from' => '2027-05-14', 'to' => '2027-05-16'];

    private const array LAKE = ['name' => 'Lake Inn', 'text' => null, 'url' => 'https://inn.example', 'phone' => null,
        'season' => null, 'isBooked' => true];

    private function __construct()
    {
    }

    /** @return array<string, mixed> the plan of the trip as a whole */
    public static function head(): array
    {
        return self::HEAD + [
            'ideas' => [['id' => 'spot-1'], ['id' => 'spot-2']],
            'trail' => ['id' => 'trail-1', 'name' => 'Heron River Trail'],
            'otherDates' => [self::LATER + ['note' => null]],
            'files' => [['name' => 'Ferry ticket', 'note' => null, 'file' => ['id' => 'file-9']]],
        ];
    }

    /** @return array<string, mixed> the same as the tools give it */
    public static function headShown(): array
    {
        $head = array_filter(self::HEAD, static fn(mixed $value): bool => $value !== null);

        return [
            'todos' => [self::TICKETS_SHOWN, self::BED_SHOWN, self::DAYS_OFF_SHOWN],
            'open' => [['what' => 'Is the coast road open?']], 'ideaIds' => ['spot-1', 'spot-2'],
            'trail' => ['id' => 'trail-1', 'name' => 'Heron River Trail'], 'otherDates' => [self::LATER],
            'files' => [['name' => 'Ferry ticket', 'fileId' => 'file-9']],
        ] + $head;
    }

    /** @return array<string, mixed> the trip with its plan */
    public static function plan(): array
    {
        return [
            'timeZone' => 'Europe/Norland', 'trip' => self::TRIP + self::MEASURES, 'head' => self::head(),
            'days' => [self::firstDay(), self::secondDay(), self::emptyDay()],
        ];
    }

    /** @return list<array<string, mixed>> its days in short, as the tools give them */
    public static function daysShown(): array
    {
        return [
            [
                'number' => 1, 'date' => '2027-04-30', 'version' => 4, 'kind' => 'RIDE', 'title' => 'To the lake',
                'brief' => 'Ferry at 9:00', 'distanceMeters' => 62000.0, 'climbMeters' => 540, 'night' => 'Lake Inn',
                'isNightBooked' => true, 'open' => ['Is the ferry daily?'],
                'versions' => [
                    ['name' => 'Sleep at the lake'],
                    ['name' => 'Ride on', 'distanceMeters' => 80000.0, 'climbMeters' => 700],
                ],
                'chosen' => 1, 'adminPath' => '/trips/trip%2F1/day/1',
            ],
            [
                'number' => 2, 'date' => '2027-05-01', 'version' => 2, 'kind' => 'RIDE', 'title' => 'Along the coast',
                'distanceMeters' => 69000.5, 'climbMeters' => 700, 'open' => [], 'versions' => [], 'chosen' => 0,
                'adminPath' => '/trips/trip%2F1/day/2',
            ],
            [
                'number' => 3, 'date' => '2027-05-02', 'version' => 0, 'kind' => 'REST', 'open' => [], 'versions' => [],
                'chosen' => 0, 'adminPath' => '/trips/trip%2F1/day/3',
            ],
        ];
    }

    /** @return array<string, mixed> the first day as the tools give it whole, and as it is saved */
    public static function firstDayShown(): array
    {
        $time = ['isRestOfRide' => false];

        return [
            'kind' => 'RIDE', 'title' => 'To the lake', 'brief' => 'Ferry at 9:00', 'open' => ['Is the ferry daily?'],
            'chosen' => 1, 'lead' => 'Over the **old pass**.',
            'route' => self::routeShown(62000.0, 540) + ['fileName' => 'day-1.gpx', 'fileId' => 'file-1'],
            'versions' => [
                [
                    'name' => 'Sleep at the lake', 'endsThere' => true,
                    'times' => [
                        ['at' => 450, 'kind' => 'MOVING', 'what' => 'Off'] + $time,
                        [
                            'at' => 540, 'kind' => 'FIXED', 'what' => 'Ferry', 'alongMeters' => 9000,
                            'beThereBy' => 525, 'wayMinutes' => 40, 'leaveFrom' => 0, 'source' => 'A timetable of 2022',
                        ] + $time,
                    ],
                    'goesWith' => [],
                ],
                [
                    'name' => 'Ride on', 'endsThere' => false, 'times' => [],
                    'route' => self::routeShown(80000.0, 700),
                    'goesWith' => [['day' => 2, 'version' => 0]],
                ],
            ],
            'night' => ['name' => 'Lake Inn', 'url' => 'https://inn.example', 'isBooked' => true],
            'notes' => [['what' => 'Cash', 'note' => 'The ferry takes no cards.']],
            'otherWays' => [['name' => 'By the valley', 'route' => self::routeShown(50000.0, 90)]],
            'backup' => [
                'title' => 'No ferry', 'steps' => [['what' => 'Ride around']],
                'legs' => [['minutes' => 15, 'ferry' => 'North ferry', 'departures' => [600, 720]]],
            ],
            'sights' => [['name' => 'Old lighthouse', 'latitude' => 12.5, 'longitude' => -34.25]],
        ];
    }

    /**
     * What a change answers with.
     *
     * @param array<string, mixed> $record
     */
    public static function done(string $request, array $record): Reply
    {
        return new Reply([self::REQUESTS[$request][1] => $record + ['userErrors' => []]]);
    }

    /** @return array<string, mixed> */
    private static function firstDay(): array
    {
        $time = [
            'note' => null, 'stay' => null, 'alongMeters' => null, 'beThereBy' => null, 'wayMinutes' => null,
            'leaveFrom' => null, 'readyAt' => null, 'isRestOfRide' => false, 'arrivesAt' => null, 'why' => null,
            'ifMissed' => null, 'phone' => null, 'source' => null, 'doubt' => null, 'opensAt' => null,
        ];
        $version = ['title' => null, 'timesNote' => null, 'route' => null, 'night' => null, 'goesWith' => []];

        return [
            'number' => 1, 'day' => '2027-04-30', 'version' => 4, 'kind' => 'RIDE', 'title' => 'To the lake',
            'brief' => 'Ferry at 9:00', 'label' => null, 'open' => ['Is the ferry daily?'], 'chosen' => 1,
            'lead' => 'Over the **old pass**.', 'timeZone' => null, 'timesNote' => null,
            'route' => ['fileName' => 'day-1.gpx', 'file' => ['id' => 'file-1']]
                + self::route(62000.0, 540, '_p~iF~ps|U'),
            'versions' => [
                [
                    'name' => 'Sleep at the lake', 'endsThere' => true,
                    'times' => [
                        ['at' => 450, 'kind' => 'MOVING', 'what' => 'Off'] + $time,
                        [
                            'at' => 540, 'kind' => 'FIXED', 'what' => 'Ferry', 'alongMeters' => 9000,
                            'beThereBy' => 525, 'wayMinutes' => 40, 'leaveFrom' => 0, 'source' => 'A timetable of 2022',
                        ] + $time,
                    ],
                ] + $version,
                [
                    'name' => 'Ride on', 'endsThere' => false, 'times' => [],
                    'route' => self::route(80000.0, 700, '_p~iF~ps|U'),
                    'goesWith' => [['day' => 2, 'version' => 0]],
                ] + $version,
            ],
            'night' => self::LAKE,
            'notes' => [['what' => 'Cash', 'note' => 'The ferry takes no cards.']],
            'otherWays' => [[
                'name' => 'By the valley', 'when' => null, 'minutes' => null, 'route' => self::route(50000.0, 90, ''),
            ]],
            'backup' => [
                'title' => 'No ferry', 'text' => null, 'note' => null, 'tooLate' => null,
                'steps' => [['what' => 'Ride around', 'note' => null, 'length' => null]],
                'legs' => [[
                    'minutes' => 15, 'rideMeters' => null, 'to' => null, 'ferry' => 'North ferry',
                    'everyMinutes' => null, 'departures' => [600, 720],
                ]],
            ],
            'sights' => [[
                'name' => 'Old lighthouse', 'where' => null, 'text' => null, 'url' => null, 'latitude' => 12.5,
                'longitude' => -34.25, 'credit' => null,
            ]],
        ];
    }

    /** @return array<string, mixed> a day whose way has no line yet */
    private static function secondDay(): array
    {
        return [
            'number' => 2, 'day' => '2027-05-01', 'version' => 2, 'title' => 'Along the coast', 'kind' => 'RIDE',
            'route' => self::route(69000.5, 700, ''),
        ] + self::emptyDay();
    }

    /** @return array<string, mixed> a day nothing was planned for */
    private static function emptyDay(): array
    {
        return [
            'number' => 3, 'day' => '2027-05-02', 'version' => 0, 'kind' => 'REST', 'title' => null, 'brief' => null,
            'label' => null, 'open' => [], 'chosen' => 0, 'lead' => null, 'timeZone' => null, 'timesNote' => null,
            'route' => null, 'versions' => [], 'night' => null, 'notes' => [], 'otherWays' => [], 'backup' => null,
            'sights' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function route(float $meters, int $climb, string $line): array
    {
        return self::routeShown($meters, $climb) + ['line' => $line, 'fileName' => null, 'file' => null];
    }

    /** @return array<string, mixed> */
    private static function routeShown(float $meters, int $climb): array
    {
        return [
            'distanceMeters' => $meters, 'climbMeters' => $climb,
            'unpaved' => [['fromMeters' => 100, 'toMeters' => 900]],
            'facts' => [['name' => 'Highest point', 'value' => '410 m']],
            'towns' => [['alongMeters' => 0, 'name' => 'Riverton']],
            'points' => [[
                'alongMeters' => 4000, 'kind' => 'WATER', 'name' => 'Spring', 'latitude' => 12.25, 'longitude' => -34.5,
            ]],
        ];
    }
}
