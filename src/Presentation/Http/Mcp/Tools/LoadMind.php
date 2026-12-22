<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\LoadMind\LoadMind as LoadMindUseCase;
use App\Presentation\Http\Mcp\Tool;

final class LoadMind implements Tool
{
    public function name(): string
    {
        return 'load_mind';
    }

    public function description(): string
    {
        return 'Load what guides you in every conversation with the owner: call it first, once per conversation, '
            . 'before any other tool. core holds the core memories: follow them. skills lists how the owner wants '
            . 'recurring work done, each with when it is used (appliesWhen): before such work, read it with '
            . 'read_skill. The owner approved all of it. waitingForApproval counts what is saved but not approved '
            . 'yet, which is not in force; the owner approves at adminPath.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'core' => ['type' => 'array', 'items' => BrainSchema::guidanceText([
                    'memoryId' => BrainSchema::memoryId(),
                    'newerVersionWaits' => ['type' => 'boolean'],
                ])],
                'skills' => ['type' => 'array', 'items' => BrainSchema::guidanceText([
                    'memoryId' => BrainSchema::memoryId(),
                    'newerVersionWaits' => ['type' => 'boolean'],
                ])],
                'waitingForApproval' => ['type' => 'integer'],
                'adminPath' => ['type' => 'string'],
            ],
            'required' => ['core', 'skills', 'waitingForApproval', 'adminPath'],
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
        return 'LoadMind';
    }

    public function useCase(): string
    {
        return LoadMindUseCase::class;
    }
}
