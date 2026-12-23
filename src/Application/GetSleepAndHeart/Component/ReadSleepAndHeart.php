<?php

declare(strict_types=1);

namespace App\Application\GetSleepAndHeart\Component;

use App\Application\Shared\Fields;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The latest night and heart rate of the days asked for, their course, and how fresh all of it is. */
final readonly class ReadSleepAndHeart
{
    public const array NIGHT = [
        'day', 'bedtime', 'wakeTime', 'asleepMinutes', 'napMinutes', 'deepMinutes', 'lightMinutes', 'remMinutes',
        'awakeMinutes', 'score', 'averageHeartRate',
    ];
    public const array HEART_DAY = ['day', 'resting', 'lowest', 'highest'];
    public const array HRV = ['lastNight', 'weekly', 'usualFrom', 'usualTo', 'status'];
    public const array SLEEP_POINT = [
        'startsOn', 'count', 'averageMinutes', 'shortestMinutes', 'longestMinutes', 'deepMinutes', 'lightMinutes',
        'remMinutes', 'awakeMinutes', 'score', 'averageHeartRate',
    ];
    public const array HEART_POINT = [
        'startsOn', 'count', 'averageResting', 'lowestResting', 'highestResting', 'averageHrv',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $answer = $this->gateway->execute('GetSleepAndHeart', $input->data);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $nights = self::latest($answer->data['nights'] ?? null);
        $heartDays = self::latest($answer->data['heartDays'] ?? null);
        $sleepTrend = $answer->data['sleepTrend'] ?? null;
        $heartTrend = $answer->data['heartTrend'] ?? null;
        $status = $answer->data['healthStatus'] ?? null;
        if (
            $nights === null || $heartDays === null || !is_array($sleepTrend) || !is_array($heartTrend)
            || !is_array($status)
        ) {
            return new Problem('unavailable', 'The health service gave no usable answer. Try again shortly.');
        }
        [$night, $nightCount] = $nights;
        [$heartDay, $heartDayCount] = $heartDays;
        $problem = $status['problem'] ?? null;

        return new Reply([
            'latestNight' => $night === null ? null : Fields::only($night, self::NIGHT),
            'nights' => $nightCount,
            'latestHeartDay' => $heartDay === null ? null : self::heartDay($heartDay),
            'heartDays' => $heartDayCount,
            'by' => $input->data['by'],
            'sleepTrend' => self::points($sleepTrend, self::SLEEP_POINT),
            'heartTrend' => self::points($heartTrend, self::HEART_POINT),
            'readFromGarminAt' => $status['lastSuccessAt'] ?? null,
            'syncProblem' => is_array($problem) ? Fields::only($problem, ['message', 'whatToDo']) : null,
        ]);
    }

    /** @return array{array<mixed>|null, int}|null the newest one and how many there are; null when it is no list */
    private static function latest(mixed $list): ?array
    {
        $nodes = is_array($list) ? $list['nodes'] ?? null : null;
        $count = is_array($list) ? $list['totalCount'] ?? null : null;
        if (!is_array($nodes) || !is_int($count)) {
            return null;
        }
        $latest = $nodes[0] ?? null;

        return [is_array($latest) ? $latest : null, $count];
    }

    /**
     * @param array<mixed> $day
     * @return array<string, mixed>
     */
    private static function heartDay(array $day): array
    {
        $hrv = $day['hrv'] ?? null;

        return Fields::only($day, self::HEART_DAY) + ['hrv' => is_array($hrv) ? Fields::only($hrv, self::HRV) : null];
    }

    /**
     * @param array<mixed> $trend
     * @param list<string> $fields
     * @return list<array<string, mixed>>
     */
    private static function points(array $trend, array $fields): array
    {
        return array_map(
            static fn (array $point): array => Fields::only($point, $fields),
            array_values(array_filter($trend, is_array(...))),
        );
    }
}
