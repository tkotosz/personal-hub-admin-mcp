<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListBills\ListBills as ListBillsUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class ListBills implements Tool
{
    public function name(): string
    {
        return 'list_bills';
    }

    public function description(): string
    {
        return 'List utility and other bills by property, state, type, provider or usage period, the latest '
            . 'period first, a page at a time. inStatement false gives the bills waiting to be passed on '
            . 'to a tenant. For the monthly statements start with get_billing_month; for sums use '
            . 'get_bill_costs, never add up a page.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'propertyId' => BillsSchema::text('From get_billing_month.'),
                'personal' => [
                    'type' => 'boolean',
                    'description' => 'Only the owner\'s own bills (true), or only the properties\' (false).',
                ],
                'state' => BillsSchema::oneOf(BillInput::STATES),
                'type' => BillsSchema::oneOf(BillInput::TYPES),
                'provider' => BillsSchema::text('As a bill names it.'),
                'periodFrom' => BillsSchema::day('The usage period overlaps the days from here.'),
                'periodTo' => BillsSchema::day('And up to here.'),
                'inStatement' => ['type' => 'boolean'],
                'first' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => BillInput::MAX_PAGE,
                    'default' => 20,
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
                'bills' => ['type' => 'array', 'items' => BillsSchema::listedBill()],
                'totalCount' => ['type' => 'integer'],
                'nextCursor' => ['type' => ['string', 'null']],
            ],
            'required' => ['bills', 'totalCount', 'nextCursor'],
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
        return 'ListBills';
    }

    public function useCase(): string
    {
        return ListBillsUseCase::class;
    }
}
