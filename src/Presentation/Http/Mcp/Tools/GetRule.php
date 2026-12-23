<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetRule\GetRule as GetRuleUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetRule implements Tool
{
    public function name(): string
    {
        return 'get_rule';
    }

    public function description(): string
    {
        return 'One automation rule in full: its document (what starts it and its steps) and its 10 '
            . 'latest runs. For why a rule did or did not do something, open one of the runs with '
            . 'get_rule_run. A run that ends STOPPED met a check that did not hold: that is normal. No '
            . 'run at all means it never started.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ruleId' => InventorySchema::text('From list_rules.'),
            ],
            'required' => ['ruleId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'rule' => RuleSchema::wholeRule(),
            'latestRuns' => InventorySchema::listOf(RuleSchema::run()),
        ]);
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
        return 'GetRule';
    }

    public function useCase(): string
    {
        return GetRuleUseCase::class;
    }
}
