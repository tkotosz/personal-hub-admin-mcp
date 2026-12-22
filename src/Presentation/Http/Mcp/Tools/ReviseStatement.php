<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ReviseStatement\ReviseStatement as ReviseStatementUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class ReviseStatement implements Tool
{
    public function name(): string
    {
        return 'revise_statement';
    }

    public function description(): string
    {
        return 'Change a draft statement\'s bills, lines or message until the owner approves it. Each one '
            . 'given replaces the whole of what was there; one left out is kept; an empty message or an '
            . 'empty list of lines removes it. Nothing is sent. Refused once it is no longer a draft.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'statementId' => BillsSchema::text(),
                'bills' => BillsSchema::statementBills(),
                'lines' => BillsSchema::lines(),
                'message' => ['type' => 'string', 'maxLength' => BillInput::MAX_MESSAGE],
            ],
            'required' => ['statementId'],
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
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'ReviseStatement';
    }

    public function useCase(): string
    {
        return ReviseStatementUseCase::class;
    }
}
