<?php

declare(strict_types=1);

namespace App\Tests\Application;

/** Lakes as the trips service answers them in the scenarios, and as the tools give them: all made up. */
final class LakeReplies
{
    private const array MIRROR = [
        'id' => 'lake/1', 'name' => 'Mirror Lake', 'loopMeters' => 42000.0, 'timeZone' => 'Europe/Norland',
        'text' => 'Once around, every spring.', 'hasPage' => true,
        'sums' => [
            'count' => 2, 'distanceMeters' => 85300.5, 'durationSeconds' => 16200, 'fastestSeconds' => 7200,
            'elevationGainMeters' => 210.5, 'firstFrom' => '2026-05-01', 'firstTo' => '2026-05-02',
            'lastTo' => '2026-08-15', 'rideMeters' => null,
        ],
    ];
    private const array HERON = [
        'id' => 'lake-2', 'name' => 'Heron Pond', 'loopMeters' => 9000.0, 'timeZone' => 'Europe/Norland',
        'text' => null, 'hasPage' => false,
        'sums' => [
            'count' => 0, 'distanceMeters' => 0.0, 'durationSeconds' => 0, 'fastestSeconds' => null,
            'elevationGainMeters' => null, 'firstFrom' => null, 'firstTo' => null, 'lastTo' => null,
            'rideMeters' => null,
        ],
    ];
    private const array LAPS = [
        [
            'id' => 'lap-1', 'name' => 'Two days around', 'title' => 'Two days around', 'from' => '2026-05-01',
            'to' => '2026-05-02', 'dayCount' => 2, 'activityIds' => ['ride-1', 'ride-2'], 'distanceMeters' => 43100.5,
            'durationSeconds' => 9000, 'elevationGainMeters' => 220.0, 'rideMeters' => null, 'isFastest' => false,
            'notFastestBecause' => null, 'isByHand' => true, 'isOffSite' => false,
        ],
        [
            'id' => 'lap-2', 'name' => 'Around from Northtown', 'title' => null, 'from' => '2026-08-15',
            'to' => '2026-08-15', 'dayCount' => 1, 'activityIds' => ['ride-3'], 'distanceMeters' => 42200.0,
            'durationSeconds' => 7200, 'elevationGainMeters' => 210.5, 'rideMeters' => null, 'isFastest' => true,
            'notFastestBecause' => null, 'isByHand' => false, 'isOffSite' => false,
        ],
    ];
    private const array LEFT_OUT = [
        [
            'id' => 'lap-3', 'name' => 'To the market', 'title' => null, 'from' => '2026-06-06', 'to' => '2026-06-06',
            'dayCount' => 1, 'activityIds' => ['ride-4'], 'distanceMeters' => 39000.0, 'durationSeconds' => 8100,
            'elevationGainMeters' => null, 'rideMeters' => 61000.0, 'isFastest' => false,
            'notFastestBecause' => 'Not all of it was recorded.', 'isByHand' => false, 'isOffSite' => true,
        ],
    ];

    private function __construct()
    {
    }

    /** @return array<string, mixed> the list, the longest loop first */
    public static function listed(): array
    {
        return [
            'title' => 'Lakes of Norland', 'text' => null, 'isOnSite' => true,
            'lakes' => [self::MIRROR + self::ofMirror(), self::HERON + ['site' => null, 'spot' => null]],
        ];
    }

    /** @return array<string, mixed> a lake with its laps */
    public static function whole(): array
    {
        return self::MIRROR + self::ofMirror() + ['laps' => self::LAPS, 'leftOut' => self::LEFT_OUT];
    }

    /** @return array<string, mixed> the same as the tools give it */
    public static function listedShown(): array
    {
        return [
            'title' => 'Lakes of Norland', 'text' => null, 'isOnSite' => true, 'adminPath' => '/lakes',
            'lakes' => [
                self::mirrorShown(),
                self::HERON + ['isOnSite' => false, 'spotId' => null, 'adminPath' => '/lakes/lake-2'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function wholeShown(): array
    {
        return self::mirrorShown() + ['laps' => self::LAPS, 'leftOut' => self::LEFT_OUT];
    }

    /** @return array<string, mixed> */
    private static function mirrorShown(): array
    {
        return self::MIRROR + ['isOnSite' => true, 'spotId' => 'spot-1', 'adminPath' => '/lakes/lake%2F1'];
    }

    /** @return array<string, mixed> what it is elsewhere */
    private static function ofMirror(): array
    {
        return ['site' => ['slug' => 'around-mirror-lake'], 'spot' => ['id' => 'spot-1']];
    }
}
