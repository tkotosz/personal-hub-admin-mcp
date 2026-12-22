<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SwitchRule\SwitchRule as SwitchRuleUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class SwitchRule implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'switch_rule';
    }

    public function description(): string
    {
        return 'Turn an automation rule on or off, when the owner asks. Off: it no longer starts, and '
            . 'its runs that are not finished are cancelled. On also clears a pause: find out first '
            . 'why it paused itself (pausedReason). Deleting a rule is done in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ruleId' => InventorySchema::text('From list_rules.'),
                'on' => ['type' => 'boolean'],
            ],
            'required' => ['ruleId', 'on'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'rule' => RuleSchema::rule(),
        ]);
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
        return 'SwitchRule';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['SwitchRuleOff'];
    }

    public function useCase(): string
    {
        return SwitchRuleUseCase::class;
    }
}
