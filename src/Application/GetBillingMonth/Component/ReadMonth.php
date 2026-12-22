<?php

declare(strict_types=1);

namespace App\Application\GetBillingMonth\Component;

use App\Application\GetBillingMonth\Data\MonthRecords;
use App\Application\Shared\Bills\BillAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;

/** Everything the month needs, read in one request. */
final readonly class ReadMonth
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): MonthRecords|Problem
    {
        $result = $this->gateway->execute('GetBillingMonth', []);
        if ($result instanceof Problem) {
            return $result;
        }
        $properties = BillAnswer::rows($result->data['properties'] ?? null);
        $waiting = BillAnswer::page($result, 'waiting');
        $unassigned = BillAnswer::page($result, 'unassigned');
        $unreadable = BillAnswer::page($result, 'unreadable');
        $statements = BillAnswer::page($result, 'statements');
        $month = $input->data['month'] ?? null;
        if (
            $properties === null || $waiting instanceof Problem || $unassigned instanceof Problem
            || $unreadable instanceof Problem || $statements instanceof Problem || !is_string($month)
        ) {
            return BillAnswer::unavailable();
        }

        return new MonthRecords(
            $month,
            $properties,
            $waiting['nodes'],
            [...$unassigned['nodes'], ...$unreadable['nodes']],
            $statements['nodes'],
            $waiting['more'] || $unassigned['more'] || $unreadable['more'],
            $statements['more'],
        );
    }
}
