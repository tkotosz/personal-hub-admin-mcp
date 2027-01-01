<?php

declare(strict_types=1);

namespace App\Application\ReadTripPlan\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Trips\PlanAnswer;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The plan as a whole, or the one day asked for in the shape it is saved in. */
final readonly class ReadPlan
{
    /** What is said of a day beside the day itself, which is saved without these. */
    private const array BESIDE = ['number' => true, 'day' => true, 'version' => true];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $number = $input->data['dayNumber'] ?? null;
        $plan = PlanAnswer::trips()->one($this->gateway->execute('ReadTripPlan', [
            'id' => $input->data['tripId'],
            'whole' => $number !== null,
        ]), 'tripPlan');
        if ($plan instanceof Problem) {
            return $plan;
        }
        if (!is_array($plan['trip'] ?? null)) {
            return PlanAnswer::trips()->unavailable();
        }
        $about = ['trip' => PlanRows::measured($plan['trip']), 'timeZone' => $plan['timeZone'] ?? null];
        if ($number === null) {
            return new Reply($about + [
                'plan' => PlanRows::head(is_array($plan['head'] ?? null) ? $plan['head'] : []),
                'days' => PlanRows::days($plan),
            ]);
        }
        $days = InventoryAnswer::rows($plan['days'] ?? null) ?? [];
        $day = array_find($days, static fn(array $day): bool => ($day['number'] ?? null) === $number);

        return $day === null
            ? new Problem('not_found', 'The trip has no such day: it has ' . count($days) . '.')
            : new Reply($about + self::whole($day));
    }

    /**
     * @param array<mixed> $day
     * @return array<string, mixed>
     */
    private static function whole(array $day): array
    {
        $versions = InventoryAnswer::rows($day['versions'] ?? null) ?? [];

        return [
            'dayNumber' => $day['number'] ?? null,
            'date' => $day['day'] ?? null,
            'version' => $day['version'] ?? null,
            'isDrawn' => self::isDrawn($day),
            'drawnVersions' => array_keys(array_filter($versions, self::isDrawn(...))),
            'day' => PlanRows::known(array_diff_key($day, self::BESIDE)),
        ];
    }

    /** @param array<mixed> $way a day, or one of its versions */
    private static function isDrawn(array $way): bool
    {
        $route = is_array($way['route'] ?? null) ? $way['route'] : [];

        return ($route['line'] ?? '') !== '';
    }
}
