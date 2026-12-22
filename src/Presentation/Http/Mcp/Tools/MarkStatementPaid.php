<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MarkStatementPaid\MarkStatementPaid as MarkStatementPaidUseCase;
use App\Presentation\Http\Mcp\Tool;

final class MarkStatementPaid implements Tool
{
    public function name(): string
    {
        return 'mark_statement_paid';
    }

    public function description(): string
    {
        return 'Record that a tenant paid a sent statement, when the owner says so.';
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
        return true;
    }

    public function operation(): string
    {
        return 'MarkStatementPaid';
    }

    public function useCase(): string
    {
        return MarkStatementPaidUseCase::class;
    }
}
