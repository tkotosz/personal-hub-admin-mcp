<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AssignBill\AssignBill as AssignBillUseCase;
use App\Presentation\Http\Mcp\Tool;

final class AssignBill implements Tool
{
    public function name(): string
    {
        return 'assign_bill';
    }

    public function description(): string
    {
        return 'Give a bill its property, or keep it as the owner\'s own with personal true (exactly one of '
            . 'them). The place learns the bill\'s numbers, so later bills like it follow by themselves: '
            . 'ask the owner when the place is not certain. Refused for a bill in a statement of another '
            . 'place.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'billId' => BillsSchema::text('From the problem bills of get_billing_month.'),
                'propertyId' => BillsSchema::text('From get_billing_month.'),
                'personal' => ['type' => 'boolean'],
            ],
            'required' => ['billId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['bill' => BillsSchema::wholeBill()],
            'required' => ['bill'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'AssignBill';
    }

    public function useCase(): string
    {
        return AssignBillUseCase::class;
    }
}
