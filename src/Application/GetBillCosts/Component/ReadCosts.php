<?php

declare(strict_types=1);

namespace App\Application\GetBillCosts\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The totals per group and overall, each currency on its own. */
final readonly class ReadCosts
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $costs = BillAnswer::one($this->gateway->execute('GetBillCosts', $input->data), 'costs');
        if ($costs instanceof Problem) {
            return $costs;
        }
        $groups = BillAnswer::rows($costs['groups'] ?? null);
        $totals = self::totals($costs);
        if ($groups === null || $totals === null) {
            return BillAnswer::unavailable();
        }

        return new Reply([
            ...BillRows::fields($costs, ['from', 'to', 'groupBy']),
            'groups' => array_map(static fn(array $group): array => [
                ...BillRows::fields($group, ['key', 'label']),
                'totals' => self::totals($group) ?? [],
            ], $groups),
            'totals' => $totals,
            ...BillRows::fields($costs, ['notCounted', 'unassigned']),
        ]);
    }

    /**
     * @param array<mixed> $record
     * @return list<array<string, mixed>>|null
     */
    private static function totals(array $record): ?array
    {
        $totals = BillAnswer::rows($record['totals'] ?? null);

        return $totals === null ? null : array_map(
            static fn(array $total): array => BillRows::fields($total, ['currency', 'amount']),
            $totals,
        );
    }
}
