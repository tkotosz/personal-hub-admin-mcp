<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetBillCosts\GetBillCosts as GetBillCostsUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class GetBillCosts implements Tool
{
    public function name(): string
    {
        return 'get_bill_costs';
    }

    public function description(): string
    {
        return 'Total the bills whose usage period starts in the given months, grouped by month, type, '
            . 'property or provider: what the utilities or the owner\'s fixed costs came to. Currencies '
            . 'stay separate. Rent is left out: tenants owe it to the owner. notCounted and unassigned say '
            . 'how many bills are missing from the totals. For things bought use get_spending.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => BillsSchema::month('The first month.'),
                'to' => BillsSchema::month('The last month, included.'),
                'groupBy' => BillsSchema::oneOf(BillInput::GROUPINGS) + ['default' => 'MONTH'],
            ],
            'required' => ['from', 'to'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => ['type' => 'string'],
                'to' => ['type' => 'string'],
                'groupBy' => ['type' => 'string'],
                'groups' => ['type' => 'array', 'items' => BillsSchema::costGroup()],
                'totals' => ['type' => 'array', 'items' => BillsSchema::currencyTotal()],
                'notCounted' => ['type' => 'integer'],
                'unassigned' => ['type' => 'integer'],
            ],
            'required' => ['from', 'to', 'groupBy', 'groups', 'totals', 'notCounted', 'unassigned'],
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
        return 'GetBillCosts';
    }

    public function useCase(): string
    {
        return GetBillCostsUseCase::class;
    }
}
