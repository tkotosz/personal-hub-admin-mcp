<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveRule\SaveRule as SaveRuleUseCase;
use App\Application\Shared\Rules\RuleInput;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class SaveRule implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'save_rule';
    }

    public function description(): string
    {
        return 'Make an automation rule, or with ruleId replace one (its whole document; get_rule has '
            . 'the present one). A rule acts by itself from then on and a new one is on at once, so '
            . 'save only what the owner asked for, after try_rule. document is {"trigger": T, "steps": '
            . '[S, …]}. T: {"event": "sync.item.received"}, {"schedule": {"cron": "0 8 * * 1-5"}} (the '
            . 'owner\'s time zone; or {"at": moment}, {"every": "1h"}) or {"manual": {"inputs": '
            . '{"name": "String"}}}. S has an optional id and if (a condition or a list; the step is '
            . 'skipped unless they hold) and one of: check (conditions; the run stops quietly unless '
            . 'all hold), call (an action from list_rule_parts) with inputs, wait (events with match) '
            . 'with timeout, delay ("2d"), notify {title, text, link, urgency: low|normal|high, once: '
            . 'true to switch the rule off after its first notification}, reminder, stop, ask {question, '
            . 'text, link, key, expiresIn, choices: [{label, do: [S, …]}]} (the owner picks on the page To '
            . 'decide, then the steps of that choice run). A condition '
            . 'is {"value": "{{ trigger.data.source }}", "equals": "telex"}, with one of equals, '
            . 'notEquals, in, notIn, exists, contains, hasAny, hasPhrase, lacksPhrase, matches (* is '
            . 'any text), greaterThan, lessThan, within, olderThan. References: {{ trigger.data.… }}, '
            . '{{ trigger.inputs.… }}, {{ steps.<id>.… }}. A step with allowDestructive is refused: '
            . 'the owner saves such a rule in Admin; in a choice of ask it is allowed, as the owner sees it '
            . 'and picks it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ruleId' => InventorySchema::text('From list_rules: the rule to replace. Left out: a new one.'),
                'name' => InventorySchema::text('What it does, in the owner\'s words.', RuleInput::MAX_NAME),
                'document' => RuleSchema::document('What starts it and its steps.'),
                'notifyOnFailure' => [
                    'type' => 'boolean',
                    'description' => 'Tell the owner when it fails. True for a new rule, unchanged for another.',
                ],
            ],
            'required' => ['name', 'document'],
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
        return false;
    }

    public function operation(): string
    {
        return 'SaveRule';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['ChangeRule'];
    }

    public function useCase(): string
    {
        return SaveRuleUseCase::class;
    }
}
