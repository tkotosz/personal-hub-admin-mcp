<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class GetSpending implements Tool
{
    public function name(): string { return 'get_spending'; }
    public function description(): string { return 'Summarize item prices less refunds, grouped by category or year. Totals remain separate by currency; shipping is excluded.'; }
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'groupBy' => ['type' => 'string', 'enum' => ['CATEGORY', 'YEAR']],
            'from' => ['type' => 'string', 'format' => 'date'],
            'to' => ['type' => 'string', 'format' => 'date'],
        ], 'required' => ['groupBy'], 'additionalProperties' => false];
    }
    public function outputSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'filters' => ['type' => 'object', 'properties' => ['groupBy' => ['type' => 'string', 'enum' => ['CATEGORY', 'YEAR']], 'from' => ['type' => ['string', 'null'], 'format' => 'date'], 'to' => ['type' => ['string', 'null'], 'format' => 'date']], 'required' => ['groupBy', 'from', 'to'], 'additionalProperties' => false],
            'currencyPolicy' => ['const' => 'separate; no conversion; item prices less refunds; shipping excluded'],
            'itemSpending' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'category' => ['anyOf' => [['type' => 'object', 'properties' => ['name' => ['type' => 'string']], 'required' => ['name'], 'additionalProperties' => false], ['type' => 'null']]],
                'year' => ['type' => ['integer', 'null']], 'itemCount' => ['type' => 'integer'],
                'totals' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['amount' => ['type' => 'string'], 'currency' => ['type' => 'string']], 'required' => ['amount', 'currency'], 'additionalProperties' => false]],
            ], 'required' => ['category', 'year', 'itemCount', 'totals'], 'additionalProperties' => false]],
        ], 'required' => ['filters', 'currencyPolicy', 'itemSpending'], 'additionalProperties' => false];
    }
    public function readOnly(): bool { return true; }
    public function operation(): string { return 'GetSpending'; }
    public function run(Gateway $gateway, array $arguments): array
    {
        if (!in_array($arguments['groupBy'] ?? null, ['CATEGORY', 'YEAR'], true)) {
            throw new ToolError('invalid_input', 'groupBy must be CATEGORY or YEAR.');
        }
        foreach (['from', 'to'] as $date) {
            if (isset($arguments[$date]) && (!is_string($arguments[$date]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $arguments[$date]) || !checkdate((int) substr($arguments[$date], 5, 2), (int) substr($arguments[$date], 8, 2), (int) substr($arguments[$date], 0, 4)))) {
                throw new ToolError('invalid_input', "$date must be a valid YYYY-MM-DD date.");
            }
        }
        $data = $gateway->execute($this->operation(), $arguments);
        if (!isset($data['itemSpending']) || !is_array($data['itemSpending'])) {
            throw new ToolError('unavailable', 'Spending totals are unavailable. Try again shortly.');
        }
        return ['filters' => ['groupBy' => $arguments['groupBy'], 'from' => $arguments['from'] ?? null, 'to' => $arguments['to'] ?? null], 'currencyPolicy' => 'separate; no conversion; item prices less refunds; shipping excluded', 'itemSpending' => $data['itemSpending']];
    }
}
