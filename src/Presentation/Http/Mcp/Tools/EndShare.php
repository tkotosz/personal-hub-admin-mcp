<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\EndShare\EndShare as EndShareUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\AsksEveryTime;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class EndShare implements Tool, MoreOperations, AsksEveryTime
{
    public function name(): string
    {
        return 'end_share';
    }

    public function description(): string
    {
        return 'Stop a public link at once and for good, a page\'s or a file\'s, only when the owner asks for it: '
            . 'whoever has it sees nothing any more. A new link has another address. The file stays in the hub. '
            . 'To show a new version, use share_page with replaces instead.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'link' => InventorySchema::text(
                    'The link\'s address, or the shareId share_page gave.',
                    InventoryInput::MAX_ADDRESS,
                ),
            ],
            'required' => ['link'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return LinkSchema::link([]);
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
        return 'EndShare';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['WorkingShares'];
    }

    public function useCase(): string
    {
        return EndShareUseCase::class;
    }
}
