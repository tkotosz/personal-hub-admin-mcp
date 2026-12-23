<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\TryRule\TryRule as TryRuleUseCase;
use App\Presentation\Http\Mcp\Tool;

final class TryRule implements Tool
{
    public function name(): string
    {
        return 'try_rule';
    }

    public function description(): string
    {
        return 'What an automation rule would do, without doing any of it: use it before every '
            . 'save_rule. It checks the document and lists everything wrong with it, then goes through '
            . 'the steps with the event you give. list_source_items shows real values for a '
            . 'sync.item.received event. Each step says WOULD_RUN, SKIPPED, PASSED, STOPPED or '
            . 'UNKNOWN; UNKNOWN needs that step\'s made-up result in results, and the ones after it are '
            . 'not reached. missing names references that lead nowhere. NO_MATCH: this event does not '
            . 'start the rule. For a schedule, nextStarts has the next ten.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'document' => RuleSchema::document('As save_rule describes it.'),
                'event' => [
                    'type' => 'object',
                    'description' => 'The event that starts it: {"type": "sync.item.received", "data": {…}}.',
                ],
                'inputs' => ['type' => 'object', 'description' => 'For a rule started by hand: its inputs by name.'],
                'results' => ['type' => 'object', 'description' => 'Made-up results of steps, by step id.'],
                'at' => InventorySchema::text('When it would start, now when left out: 2027-01-15T09:00:00+01:00.'),
            ],
            'required' => ['document'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'nextStarts' => InventorySchema::listOf(['type' => 'string']),
            'steps' => InventorySchema::listOf(InventorySchema::record([
                'id' => InventorySchema::textOrNull(),
                'status' => InventorySchema::textOrNull(),
                'arguments' => RuleSchema::anything('The step with its references filled in.'),
                'missing' => ['type' => ['array', 'null'], 'items' => ['type' => 'string']],
            ])),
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
        return 'TryRule';
    }

    public function useCase(): string
    {
        return TryRuleUseCase::class;
    }
}
