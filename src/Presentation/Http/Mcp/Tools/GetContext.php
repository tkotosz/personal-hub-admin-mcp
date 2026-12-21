<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetContext\GetContext as GetContextUseCase;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\Tool;

final class GetContext implements Tool
{
    public function name(): string
    {
        return 'get_context';
    }

    public function description(): string
    {
        return 'Read a summary of one known owner Brain memory and its recorded place, when available.'
            . ' Use search to resolve an ambiguous name before requesting context.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN]],
            'required' => ['memoryId'],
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
                'kind' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'happenedFrom' => ['type' => ['string', 'null']],
                'happenedTo' => ['type' => ['string', 'null']],
                'happenedIn' => [
                    'type' => ['object', 'null'],
                    'properties' => [
                        'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                        'kind' => ['type' => 'string'],
                    ],
                    'required' => ['memoryId', 'kind'],
                ],
            ],
            'required' => ['memoryId', 'kind', 'title', 'happenedFrom', 'happenedTo', 'happenedIn'],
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
        return 'GetContext';
    }

    public function useCase(): string
    {
        return GetContextUseCase::class;
    }
}
