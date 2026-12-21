<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Remember\Data\AuthoredNote;
use App\Application\Remember\Remember as RememberUseCase;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\Tool;

final class Remember implements Tool
{
    public function name(): string
    {
        return 'remember';
    }

    public function description(): string
    {
        return 'Save a note on a known owner Brain memory when the owner explicitly asks to remember it.'
            . ' Supply the selected memory ID and the intended note text.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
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
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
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
