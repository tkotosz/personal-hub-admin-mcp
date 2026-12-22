<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetStatement\GetStatement as GetStatementUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetStatement implements Tool
{
    public function name(): string
    {
        return 'get_statement';
    }

    public function description(): string
    {
        return 'Read one statement with everything the message to the tenant is written from: each bill '
            . 'with the amount charged, the one-off lines, the subtotals and the total. Quote these '
            . 'amounts, never add them up.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'statementId' => BillsSchema::text('From get_billing_month or list_statements.'),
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
            'properties' => ['statement' => BillsSchema::wholeStatement()],
            'required' => ['statement'],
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
        return 'GetStatement';
    }

    public function useCase(): string
    {
        return GetStatementUseCase::class;
    }
}
