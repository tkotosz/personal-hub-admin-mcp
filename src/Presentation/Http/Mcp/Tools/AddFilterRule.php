<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddFilterRule\AddFilterRule as AddFilterRuleUseCase;
use App\Application\Shared\MemoryFields;
use App\Presentation\Http\Mcp\Tool;

final class AddFilterRule implements Tool
{
    public function name(): string
    {
        return 'add_filter_rule';
    }

    public function description(): string
    {
        return 'Add an intake filter rule: records of this service and kind that no memory holds yet are kept (keep '
            . 'true) or'
            . ' forgotten (keep false). For mail, sender is an address (a@example.com) or a host (@example.com), '
            . 'subject a'
            . ' part of the subject, any case; left out, every one. The reason is shown with every decision the rule '
            . 'makes.'
            . ' The held proposals the rule now decides are settled at once: the reply says how many. The rule can be'
            . ' removed (remove_filter_rule), but what it settled stays decided. Not idempotent: check filter_rules '
            . 'first.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'service' => BrainSchema::service(),
                'kind' => ['type' => 'string', 'enum' => MemoryFields::KINDS],
                'sender' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                'subject' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                'keep' => ['type' => 'boolean'],
                'reason' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
            ],
            'required' => ['service', 'kind', 'keep', 'reason'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'rule' => BrainSchema::rule(),
                'actionId' => ['type' => ['string', 'null']],
                'settled' => ['type' => 'integer', 'description' => 'Held proposals the rule decided.'],
            ],
            'required' => ['rule', 'actionId', 'settled'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'AddFilterRule';
    }

    public function useCase(): string
    {
        return AddFilterRuleUseCase::class;
    }
}
