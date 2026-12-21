<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FilterRules\FilterRules as FilterRulesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class FilterRules implements Tool
{
    public function name(): string
    {
        return 'filter_rules';
    }

    public function description(): string
    {
        return 'List the intake\'s filter rules, newest first (at most 100; totalCount says how many there are): what '
            . 'a service\'s'
            . ' records of a kind become when no memory holds them yet. A mail rule has a sender (an address, or '
            . '@host for a'
            . ' domain) and maybe a subject part; keep says whether it keeps or forgets what it covers.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['service' => BrainSchema::service()],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'nodes' => ['type' => 'array', 'items' => BrainSchema::rule()],
                'totalCount' => ['type' => 'integer'],
                'truncated' => ['type' => 'boolean'],
            ],
            'required' => ['nodes', 'totalCount', 'truncated'],
        ];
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
        return 'FilterRules';
    }

    public function useCase(): string
    {
        return FilterRulesUseCase::class;
    }
}
