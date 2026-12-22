<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetBillingMonth\GetBillingMonth as GetBillingMonthUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetBillingMonth implements Tool
{
    public function name(): string
    {
        return 'get_billing_month';
    }

    public function description(): string
    {
        return 'Read what the monthly statements to the tenants start from (the owner\'s számlázás), for '
            . 'the month the message is sent: per property whether it has a tenant, its rent and other '
            . 'recurring bills then, the bills not passed on yet, this month\'s statement and the one '
            . 'before it; and the bills with a problem, which wait for their property (assign_bill) or '
            . 'their fields (correct_bill). When incomplete is true, the note says what to read as well. '
            . 'For past bills use list_bills.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['month' => BillsSchema::month('The month the statements are for.')],
            'required' => ['month'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'month' => ['type' => 'string'],
                'properties' => ['type' => 'array', 'items' => BillsSchema::propertyMonth()],
                'problemBills' => ['type' => 'array', 'items' => BillsSchema::problemBill()],
                'incomplete' => ['type' => 'boolean'],
                'note' => ['type' => ['string', 'null']],
            ],
            'required' => ['month', 'properties', 'problemBills', 'incomplete', 'note'],
        ];
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'GetBillingMonth';
    }

    public function useCase(): string
    {
        return GetBillingMonthUseCase::class;
    }
}
