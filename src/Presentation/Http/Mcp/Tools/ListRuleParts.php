<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListRuleParts\Component\CheckWanted;
use App\Application\ListRuleParts\ListRuleParts as ListRulePartsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListRuleParts implements Tool
{
    public function name(): string
    {
        return 'list_rule_parts';
    }

    public function description(): string
    {
        return 'What an automation rule can be built from: the events that can start it or that it can '
            . 'wait for, and the actions a call step can run. Without arguments every one by name. '
            . 'Then give actions the names you want to use, to get what each does and takes. '
            . 'ownerOnly: it deletes, publishes or sends mail, so save_rule takes it only in a choice of an '
            . 'ask step, and ask_owner in a choice.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'service' => InventorySchema::text('Only the actions of this service: sync, media, wornways.'),
                'actions' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'minItems' => 1,
                    'maxItems' => CheckWanted::MAX_ACTIONS,
                    'description' => 'Names of actions, to get their description and inputs.',
                ],
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'events' => [
                'type' => ['array', 'null'],
                'items' => ['type' => 'string'],
                'description' => 'Null when actions were named. * is one word.',
            ],
            'actions' => InventorySchema::listOf([
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string'],
                    'service' => ['type' => 'string'],
                    'writes' => ['type' => 'boolean'],
                    'ownerOnly' => ['type' => 'boolean'],
                    'description' => ['type' => 'string'],
                    'inputs' => InventorySchema::listOf(['type' => 'object']),
                ],
                'required' => ['name', 'service', 'writes', 'ownerOnly'],
            ]),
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
        return 'ListRuleParts';
    }

    public function useCase(): string
    {
        return ListRulePartsUseCase::class;
    }
}
