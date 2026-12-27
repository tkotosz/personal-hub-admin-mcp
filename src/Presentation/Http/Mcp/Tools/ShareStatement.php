<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ShareStatement\ShareStatement as ShareStatementUseCase;
use App\Presentation\Http\Mcp\AsksEveryTime;
use App\Presentation\Http\Mcp\Tool;

final class ShareStatement implements Tool, AsksEveryTime
{
    public function name(): string
    {
        return 'share_statement';
    }

    public function description(): string
    {
        return 'Make the public link a tenant downloads a statement\'s documents from, only when the owner '
            . 'asks for it or approved the statement. Anyone with the link can download them for 30 days. '
            . 'It is sent to nobody. Calling it again makes a new link in place of the earlier one: '
            . 'list_statements and get_statement show the one there.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['statementId' => BillsSchema::text()],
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
                'statement' => BillsSchema::statement(),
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
        return false;
    }

    public function operation(): string
    {
        return 'ShareStatement';
    }

    public function useCase(): string
    {
        return ShareStatementUseCase::class;
    }
}
