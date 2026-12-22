<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\DiscardDraftStatement\DiscardDraftStatement as DiscardDraftStatementUseCase;
use App\Presentation\Http\Mcp\Tool;

final class DiscardDraftStatement implements Tool
{
    public function name(): string
    {
        return 'discard_draft_statement';
    }

    public function description(): string
    {
        return 'Throw away a draft statement made for the wrong property or month, or to start over. Its '
            . 'bills are free again. Only a draft: a sent one is voided with void_statement.';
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
        return 'DiscardDraftStatement';
    }

    public function useCase(): string
    {
        return DiscardDraftStatementUseCase::class;
    }
}
