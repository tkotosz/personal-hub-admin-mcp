<?php

declare(strict_types=1);

namespace App\Tests\Application;

/** Trails as the trips service answers them in the scenarios, and as the tool gives them: all made up. */
final class TrailReplies
{
    /** Trips and trails come in one list. */
    public const array TRIP = ['trail' => null, 'state' => 'PLANNED'] + PlanReplies::TRIP;

    private const array RIVER = [
        'id' => 'trail/1', 'name' => 'Heron River Trail', 'state' => 'ONGOING', 'from' => '2026-05-02',
        'to' => '2026-10-11',
    ];
    private const array RIVER_DONE = [
        'kind' => 'ON_FOOT', 'distanceMeters' => 46200.5, 'doneMeters' => 14100.0, 'stageCount' => 3,
        'doneStageCount' => 1,
    ];
    private const array HILLS = [
        'id' => 'trail-2', 'name' => 'Seven Hills', 'state' => 'PLANNED', 'from' => null, 'to' => null,
    ];
    private const array HILLS_DONE = [
        'kind' => 'BY_BIKE', 'distanceMeters' => 210000.0, 'doneMeters' => 0.0, 'stageCount' => 5,
        'doneStageCount' => 0,
    ];
    private const array WHOLE = [
        'id' => 'trail/1', 'name' => 'Heron River Trail', 'state' => 'ONGOING', 'timeZone' => 'Europe/Norland',
        'kind' => 'ON_FOOT', 'distanceMeters' => 46200.5, 'doneMeters' => 14100.0,
        'stages' => [
            ['number' => 0, 'name' => 'Spring to Riverton', 'distanceMeters' => 14100.0, 'climbMeters' => 310,
                'isDone' => true],
            ['number' => 1, 'name' => 'Riverton to the mill', 'distanceMeters' => 17100.5, 'climbMeters' => 420,
                'isDone' => false],
            ['number' => 2, 'name' => 'Mill to the sea', 'distanceMeters' => 15000.0, 'climbMeters' => 90,
                'isDone' => false],
        ],
        'planned' => [
            ['tripId' => 'trip-5', 'name' => 'To the mill', 'from' => '2027-04-10', 'to' => '2027-04-11',
                'stages' => [1]],
        ],
    ];

    private function __construct()
    {
    }

    /** @return array<string, mixed> in the list of trips and trails */
    public static function river(): array
    {
        return self::RIVER + ['trail' => self::RIVER_DONE];
    }

    /** @return array<string, mixed> one nothing was done of yet */
    public static function hills(): array
    {
        return self::HILLS + ['trail' => self::HILLS_DONE];
    }

    /** @return array<string, mixed> */
    public static function whole(): array
    {
        return self::WHOLE;
    }

    /** @return array<string, mixed> the same as the tool gives it */
    public static function riverShown(): array
    {
        return self::RIVER + self::RIVER_DONE + ['adminPath' => '/trails/trail%2F1'];
    }

    /** @return array<string, mixed> */
    public static function hillsShown(): array
    {
        return self::HILLS + self::HILLS_DONE + ['adminPath' => '/trails/trail-2'];
    }

    /** @return array<string, mixed> */
    public static function wholeShown(): array
    {
        return self::WHOLE + ['stageCount' => 3, 'doneStageCount' => 1, 'adminPath' => '/trails/trail%2F1'];
    }
}
