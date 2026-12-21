<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetSpending\GetSpending as GetSpendingUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetSpending implements Tool
{
    public function name(): string
    {
        return 'get_spending';
    }
    public function description(): string
    {
        return 'Summarize item prices less refunds, grouped by category or year. Totals remain '
            . 'separate by currency; shipping is excluded.';
    }
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'groupBy' => ['type' => 'string', 'enum' => ['CATEGORY', 'YEAR']],
                'from' => ['type' => 'string', 'format' => 'date'],
                'to' => ['type' => 'string', 'format' => 'date'],
            ],
            'required' => ['groupBy'],
            'additionalProperties' => false,
        ];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'filters' => [
                'type' => 'object',
                'properties' => [
                    'groupBy' => ['type' => 'string', 'enum' => ['CATEGORY', 'YEAR']],
                    'from' => ['type' => ['string', 'null'], 'format' => 'date'],
                    'to' => ['type' => ['string', 'null'], 'format' => 'date'],
                ],
                'required' => ['groupBy', 'from', 'to'],
                'additionalProperties' => false,
            ],
            'currencyPolicy' => ['const' => 'separate; no conversion; item prices less refunds; shipping excluded'],
            'itemSpending' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'category' => [
                            'anyOf' => [
                                [
                                    'type' => 'object',
                                    'properties' => ['name' => ['type' => 'string']],
                                    'required' => ['name'],
                                    'additionalProperties' => false,
                                ],
                                ['type' => 'null'],
                            ],
                        ],
                        'year' => ['type' => ['integer', 'null']],
                        'itemCount' => ['type' => 'integer'],
                        'totals' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => ['amount' => ['type' => 'string'], 'currency' => ['type' => 'string']],
                                'required' => ['amount', 'currency'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['category', 'year', 'itemCount', 'totals'],
                    'additionalProperties' => false,
                ],
            ],
        ], 'required' => ['filters', 'currencyPolicy', 'itemSpending'], 'additionalProperties' => false];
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
        return 'GetSpending';
    }

    public function useCase(): string
    {
        return GetSpendingUseCase::class;
    }
}
