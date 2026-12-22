<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListStatements\ListStatements as ListStatementsUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class ListStatements implements Tool
{
    public function name(): string
    {
        return 'list_statements';
    }

    public function description(): string
    {
        return 'List the statements to tenants by property or status, the latest month first, a page at a '
            . 'time: which are drafts, sent and not paid yet, paid or void, with their totals and links. '
            . 'Read one with get_statement.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'propertyId' => BillsSchema::text('From get_billing_month.'),
                'status' => BillsSchema::oneOf(BillInput::STATUSES),
                'first' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => BillInput::MAX_PAGE,
                    'default' => 12,
                ],
                'after' => BillsSchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'statements' => ['type' => 'array', 'items' => BillsSchema::statement()],
                'totalCount' => ['type' => 'integer'],
                'nextCursor' => ['type' => ['string', 'null']],
            ],
            'required' => ['statements', 'totalCount', 'nextCursor'],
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
        return 'ListStatements';
    }

    public function useCase(): string
    {
        return ListStatementsUseCase::class;
    }
}
