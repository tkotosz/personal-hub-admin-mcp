<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetBill\GetBill as GetBillUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetBill implements Tool
{
    public function name(): string
    {
        return 'get_bill';
    }

    public function description(): string
    {
        return 'Read one bill in full: its amounts, the numbers and the place-of-use address found on it, '
            . 'why it is not read or placed, the fields corrected by hand and the statement it is in. Its '
            . 'PDF is at documentPath in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'billId' => BillsSchema::text('From get_billing_month or list_bills.'),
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
        return 'GetBill';
    }

    public function useCase(): string
    {
        return GetBillUseCase::class;
    }
}
