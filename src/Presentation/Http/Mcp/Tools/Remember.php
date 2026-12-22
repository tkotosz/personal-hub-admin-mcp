<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Remember\Data\AuthoredNote;
use App\Application\Remember\Remember as RememberUseCase;
use App\Presentation\Http\Mcp\Tool;

final class Remember implements Tool
{
    public function name(): string
    {
        return 'remember';
    }

    public function description(): string
    {
        return 'Add a note to a known Brain memory of either mind: what the owner asks to remember about it, or '
            . 'what work on it should leave for later (its state, a decision, a lesson). The text is kept as '
            . 'given. Read the memory first (read_memory): when a note there is outdated, rewrite that one with '
            . 'change_memory instead of adding another. Not for a core memory or a skill: use save_guidance.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => BrainSchema::memoryId(),
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => AuthoredNote::MAX_TEXT_LENGTH],
            ],
            'required' => ['memoryId', 'text'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => BrainSchema::memoryId(),
                'actionId' => ['type' => 'string'],
            ],
            'required' => ['memoryId', 'actionId'],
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
        return 'Remember';
    }

    public function useCase(): string
    {
        return RememberUseCase::class;
    }
}
