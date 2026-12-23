<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetRuleRun\GetRuleRun as GetRuleRunUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetRuleRun implements Tool
{
    public function name(): string
    {
        return 'get_rule_run';
    }

    public function description(): string
    {
        return 'One run of an automation rule, step by step: what started it, and for each step what it '
            . 'was given, what it gave and what went wrong. UNCERTAIN means nobody knows if a change '
            . 'was made: the owner decides that in Admin. Runs are kept for 30 days.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'runId' => InventorySchema::text('From get_rule or get_hub_status.'),
            ],
            'required' => ['runId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'run' => RuleSchema::wholeRun(),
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
        return 'GetRuleRun';
    }

    public function useCase(): string
    {
        return GetRuleRunUseCase::class;
    }
}
