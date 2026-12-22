<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveMedia\SaveMedia as SaveMediaUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class SaveMedia implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'save_media';
    }

    public function description(): string
    {
        return 'Keep what the owner watched, read or played, or wants to. Without id it adds an entry (kind, '
            . 'status and one title at least): look with find_media first, a repeat adds a second one. Only a MOVIE '
            . 'in WANT_TO with its IMDb link is given back as it is when it is there already. With id it changes '
            . 'that entry: a field left out stays as it is, one given as null is cleared, creators and links are '
            . 'replaced as a whole. Finished with a rating: id, status FINISHED, rating {score: 8}, finishedOn, and '
            . 'times, which a change does not count by itself: one more than the entry has. Deleting is done in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => InventorySchema::text('From find_media: the entry to change. Left out: a new one.'),
                ...MediaSchema::fields(),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['entry' => MediaSchema::entry()]);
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
        return false;
    }

    public function operation(): string
    {
        return 'SaveMedia';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['ChangeMedia'];
    }

    public function useCase(): string
    {
        return SaveMediaUseCase::class;
    }
}
