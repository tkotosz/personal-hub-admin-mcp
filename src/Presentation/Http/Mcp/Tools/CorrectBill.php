<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\CorrectBill\CorrectBill as CorrectBillUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class CorrectBill implements Tool
{
    public function name(): string
    {
        return 'correct_bill';
    }

    public function description(): string
    {
        return 'Fill in or fix the fields of a bill that was not read, or was misread, from its PDF or the '
            . 'owner\'s words. Only the fields given change, and a later reading keeps them. Amounts are '
            . 'whole units, below zero for a credit. Refused for a bill in a sent statement.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'billId' => BillsSchema::text('From get_billing_month or list_bills.'),
                'provider' => BillsSchema::text(),
                'type' => BillsSchema::oneOf(BillInput::TYPES),
                'number' => BillsSchema::text('The bill\'s own number.'),
                'issuedOn' => BillsSchema::day(),
                'periodFrom' => BillsSchema::day('The first day of the usage period.'),
                'periodTo' => BillsSchema::day('Its last day.'),
                'dueOn' => BillsSchema::day(),
                'kind' => BillsSchema::oneOf(BillInput::KINDS),
                'total' => BillsSchema::amount('The bill\'s gross value.'),
                'amountToPay' => BillsSchema::amount('What is to be paid after earlier credits.'),
                'balance' => BillsSchema::amount(),
                'currency' => ['type' => 'string', 'pattern' => BillInput::CURRENCY_PATTERN],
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
        return 'CorrectBill';
    }

    public function useCase(): string
    {
        return CorrectBillUseCase::class;
    }
}
