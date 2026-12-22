<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\DeleteMemory\DeleteMemory as DeleteMemoryUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class DeleteMemory implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'delete_memory';
    }

    public function description(): string
    {
        return 'Delete one Brain memory of either mind. It is kept with everything it had, so undo_memory_change '
            . 'brings it back by the returned action ID. Only for what the owner asked to delete, or a memory '
            . 'you made by mistake. A core memory or a skill is refused: the owner removes those in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['memoryId' => BrainSchema::memoryId()],
            'required' => ['memoryId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return BrainSchema::receipt();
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
        return 'DeleteMemory';
    }

    public function moreOperations(): array
    {
        return ['FindGuidance'];
    }

    public function useCase(): string
    {
        return DeleteMemoryUseCase::class;
    }
}
