<?php

declare(strict_types=1);

namespace App\Application\GetBillingMonth\Component;

use App\Application\GetBillingMonth\Data\MonthRecords;
use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Reply;

/**
 * The month by property: its recurring bills running then, its bills waiting to be passed on, its
 * statement of the month and the one before it (void ones don't count: their month is free again).
 * A bill that can't go in a statement yet is among the problem bills, not the waiting ones.
 */
final readonly class GroupByProperty
{
    public function __invoke(MonthRecords $records): Reply
    {
        $waiting = [];
        foreach ($records->waiting as $bill) {
            if (($bill['state'] ?? null) === 'PARSED' && is_string($bill['propertyId'] ?? null)) {
                $waiting[$bill['propertyId']][] = BillRows::bill($bill);
            }
        }
        [$current, $previous, $reachedEarlier] = self::statements($records);

        $properties = [];
        $olderMissing = $records->moreStatements && !$reachedEarlier;
        foreach ($records->properties as $property) {
            $id = $property['id'] ?? null;
            if (!is_string($id)) {
                continue;
            }
            $recurring = self::running($property['recurringBills'] ?? null, $records->month);
            $hasTenant = in_array('RENT', array_column($recurring, 'type'), true);
            $properties[] = [
                ...BillRows::fields($property, ['id', 'name']),
                'hasTenant' => $hasTenant,
                'recurringBills' => $recurring,
                'waitingBills' => $waiting[$id] ?? [],
                'statement' => $current[$id] ?? null,
                'previousStatement' => $previous[$id] ?? null,
            ];
            $olderMissing = $olderMissing || ($records->moreStatements && $hasTenant && !isset($previous[$id]));
        }
        $notes = [
            ...($records->moreBills
                ? ['There are more bills than listed here: read the rest with list_bills.']
                : []),
            ...($olderMissing
                ? ['Older statements were not looked at: read them with list_statements.']
                : []),
        ];

        return new Reply([
            'month' => $records->month,
            'properties' => $properties,
            'problemBills' => array_map(BillRows::problem(...), $records->problems),
            'incomplete' => $notes !== [],
            'note' => $notes === [] ? null : implode(' ', $notes),
        ]);
    }

    /**
     * Each property's statement of the month and its latest earlier one, and whether the statements
     * read reach back before the month.
     *
     * @return array{array<string, array<string, mixed>>, array<string, array<string, mixed>>, bool}
     */
    private static function statements(MonthRecords $records): array
    {
        $current = [];
        $previous = [];
        $reachedEarlier = false;
        foreach ($records->statements as $statement) {
            $property = $statement['propertyId'] ?? null;
            $month = $statement['month'] ?? null;
            if (!is_string($property) || !is_string($month)) {
                continue;
            }
            $reachedEarlier = $reachedEarlier || $month < $records->month;
            if (($statement['status'] ?? null) === 'VOID' || $month > $records->month) {
                continue;
            }
            $row = BillRows::fields($statement, ['id', 'month', 'status', 'total', 'currency']);
            if ($month === $records->month) {
                $current[$property] ??= $row;
            } else {
                $previous[$property] ??= $row;
            }
        }

        return [$current, $previous, $reachedEarlier];
    }

    /** @return list<array<string, mixed>> the recurring bills running in the month, with their amount then */
    private static function running(mixed $recurring, string $month): array
    {
        $running = [];
        foreach (BillAnswer::rows($recurring) ?? [] as $bill) {
            $last = $bill['lastMonth'] ?? null;
            if (($bill['firstMonth'] ?? '') > $month || ($last !== null && $last < $month)) {
                continue;
            }
            $amount = null;
            foreach (BillAnswer::rows($bill['amounts'] ?? null) ?? [] as $from) {
                if (($from['fromMonth'] ?? '') <= $month) {
                    $amount = $from['amount'] ?? null;
                }
            }
            $running[] = [
                ...BillRows::fields($bill, ['id', 'label', 'type', 'frequency']),
                'amount' => is_int($amount) ? $amount : null,
                ...BillRows::fields($bill, ['currency']),
            ];
        }

        return $running;
    }
}
