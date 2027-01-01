<?php

declare(strict_types=1);

namespace App\Application\ListTripYear\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\LocalDate;
use App\Application\Shared\Trips\PlanAnswer;
use App\Application\Shared\Trips\PlanRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Safe\DateTimeImmutable;

/** The trips in the order of their days, the days off work by date, and all that is still to do for them. */
final readonly class ReadYear
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $year = PlanAnswer::trips()->one($this->gateway->execute('ListTripYear', $input->data), 'tripYear');
        if ($year instanceof Problem) {
            return $year;
        }
        $rows = $todos = $daysOff = [];
        foreach (InventoryAnswer::rows($year['trips'] ?? null) ?? [] as $trip) {
            $plan = is_array($trip['plan'] ?? null) ? $trip['plan'] : [];
            $dates = self::dates($trip, $plan['daysOff'] ?? null);
            $rows[] = PlanRows::known(PlanRows::measured($trip) + [
                'isPlanned' => $plan !== [],
                ...Fields::only($plan, ['summary', 'sleep', 'people', 'areDatesSettled', 'otherDates']),
                'datesOff' => $dates,
                ...Fields::only($plan, ['areDaysOffApproved', 'daysOffNote', 'isOnSite']),
            ]);
            $todos = [...$todos, ...self::toDo($trip, $plan)];
            $daysOff = [...$daysOff, ...$dates];
        }
        // those with a day first, the earliest first
        usort($todos, static fn(array $one, array $other): int =>
            [!isset($one['due']), $one['due'] ?? ''] <=> [!isset($other['due']), $other['due'] ?? '']);
        $allowance = $year['daysOffAllowance'] ?? null;
        // a trip over New Year has days in two years, and two trips may share a day
        $inYear = count(array_filter(array_unique($daysOff), static fn(string $date): bool =>
            (int)$date === $input->data['year']));

        return new Reply([
            'year' => $year['year'] ?? null,
            'trips' => $rows,
            'todos' => $todos,
            'daysOff' => [
                'allowance' => $allowance,
                'planned' => $inYear,
                'left' => is_int($allowance) ? $allowance - $inYear : null,
            ],
            'adminPath' => '/adventures',
        ]);
    }

    /**
     * The dates of days given by their numbers.
     *
     * @param array<mixed> $trip
     * @return list<string>
     */
    private static function dates(array $trip, mixed $numbers): array
    {
        $from = $trip['from'] ?? null;
        if (!LocalDate::valid($from) || !is_array($numbers)) {
            return [];
        }
        $dates = [];
        foreach (array_filter($numbers, is_int(...)) as $number) {
            $dates[] = new DateTimeImmutable($from)->modify('+' . ($number - 1) . ' days')->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * @param array<mixed> $trip
     * @param array<mixed> $plan
     * @return list<array<string, mixed>> what is not done, unless the trip is over
     */
    private static function toDo(array $trip, array $plan): array
    {
        $open = [];
        foreach (InventoryAnswer::rows($plan['todos'] ?? null) ?? [] as $todo) {
            if (($todo['isDone'] ?? null) !== true && ($trip['state'] ?? null) !== 'FINISHED') {
                $open[] = PlanRows::known([
                    'tripId' => $trip['id'] ?? null,
                    'trip' => $trip['name'] ?? null,
                    ...Fields::only($todo, ['id', 'what', 'note', 'due', 'dueText', 'isHard', 'phone']),
                ]);
            }
        }

        return $open;
    }
}
