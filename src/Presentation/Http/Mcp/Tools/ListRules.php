<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListRules\Component\CheckPage;
use App\Application\ListRules\ListRules as ListRulesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListRules implements Tool
{
    public function name(): string
    {
        return 'list_rules';
    }

    public function description(): string
    {
        return 'The owner\'s automation rules by name ("when this happens, do that"): on or off, why one '
            . 'paused itself, and what starts it. Look here before save_rule, so that a rule is '
            . 'changed and not made twice. get_rule has what a rule does.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'first' => InventorySchema::between(1, CheckPage::MAX_PAGE) + ['default' => 50],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'rules' => InventorySchema::listOf(RuleSchema::rule()),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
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
        return 'ListRules';
    }

    public function useCase(): string
    {
        return ListRulesUseCase::class;
    }
}
