<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\VoidStatement\VoidStatement as VoidStatementUseCase;
use App\Presentation\Http\Mcp\Tool;

final class VoidStatement implements Tool
{
    public function name(): string
    {
        return 'void_statement';
    }

    public function description(): string
    {
        return 'Void a sent or paid statement because of a mistake in it. Ask the owner first: it cannot be '
            . 'taken back. It stays on record, its bills are free again and the month can have a new '
            . 'statement. A draft is revised or discarded instead.';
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
        return 'VoidStatement';
    }

    public function useCase(): string
    {
        return VoidStatementUseCase::class;
    }
}
