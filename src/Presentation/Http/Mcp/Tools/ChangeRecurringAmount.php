<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChangeRecurringAmount\ChangeRecurringAmount as ChangeRecurringAmountUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ChangeRecurringAmount implements Tool
{
    public function name(): string
    {
        return 'change_recurring_amount';
    }

    public function description(): string
    {
        return 'Change what a recurring bill (a rent, a common cost) comes to from a month on. Its earlier '
            . 'amounts stay, and bills already made keep theirs: correct one with correct_bill if it '
            . 'should change.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'recurringBillId' => BillsSchema::text('From a property\'s recurringBills in get_billing_month.'),
                'fromMonth' => BillsSchema::month('The first month with the new amount.'),
                'amount' => ['minimum' => 0] + BillsSchema::amount(),
            ],
            'required' => ['recurringBillId', 'fromMonth', 'amount'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'receipt' => ['type' => 'string'],
                'recurringBill' => BillsSchema::recurringBill(),
            ],
            'required' => ['receipt', 'recurringBill'],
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
        return 'ChangeRecurringAmount';
    }

    public function useCase(): string
    {
        return ChangeRecurringAmountUseCase::class;
    }
}
