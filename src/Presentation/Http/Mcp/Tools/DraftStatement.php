<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\DraftStatement\DraftStatement as DraftStatementUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class DraftStatement implements Tool
{
    public function name(): string
    {
        return 'draft_statement';
    }

    public function description(): string
    {
        return 'Save a draft statement of a property for a month: the bills it passes on, each charging its '
            . 'AMOUNT_TO_PAY (the default) or its TOTAL, one-off lines and the message. It is only a '
            . 'draft: nothing is sent. The answer has the amounts and the total to write the message from. '
            . 'A property has one statement a month, so a repeat is refused, naming the one there.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'propertyId' => BillsSchema::text('From get_billing_month.'),
                'month' => BillsSchema::month('The month the message is sent.'),
                'bills' => BillsSchema::statementBills(),
                'lines' => BillsSchema::lines(),
                'message' => ['type' => 'string', 'maxLength' => BillInput::MAX_MESSAGE],
            ],
            'required' => ['propertyId', 'month', 'bills'],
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
                'statement' => BillsSchema::wholeStatement(),
            ],
            'required' => ['receipt', 'statement'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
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
        return 'DraftStatement';
    }

    public function useCase(): string
    {
        return DraftStatementUseCase::class;
    }
}
