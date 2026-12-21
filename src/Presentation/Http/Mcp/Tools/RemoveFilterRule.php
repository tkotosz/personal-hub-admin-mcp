<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\RemoveFilterRule\RemoveFilterRule as RemoveFilterRuleUseCase;
use App\Presentation\Http\Mcp\Tool;

final class RemoveFilterRule implements Tool
{
    public function name(): string
    {
        return 'remove_filter_rule';
    }

    public function description(): string
    {
        return 'Remove an intake filter rule by its ID (filter_rules lists them). From then on its records are held '
            . 'again or decided'
            . ' by other rules; what it decided before stays decided. The removal can be undone with '
            . 'undo_memory_change.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['id' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100]],
            'required' => ['id'],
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
                'actionId' => ['type' => 'string'],
                'settled' => ['type' => 'integer'],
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
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'RemoveFilterRule';
    }

    public function useCase(): string
    {
        return RemoveFilterRuleUseCase::class;
    }
}
