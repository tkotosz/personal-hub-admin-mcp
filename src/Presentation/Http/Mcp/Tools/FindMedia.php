<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindMedia\FindMedia as FindMediaUseCase;
use App\Application\Shared\Media\MediaInput;
use App\Presentation\Http\Mcp\Tool;

final class FindMedia implements Tool
{
    public function name(): string
    {
        return 'find_media';
    }

    public function description(): string
    {
        return 'What the owner watched, read and played, or wants to: movies, series, anime, manga, books and '
            . 'games, a page at a time. words: every one has to be in the titles or creators, case and accents do not '
            . 'matter. Use it to find an entry before save_media changes it, and before recommending something: '
            . 'FINISHED with a high rating was loved, DROPPED was not, WANT_TO is on the list already. Anime is '
            . 'seldom rated and games never: there the status and the progress (hours played) tell. totalCount counts '
            . 'all that match, not the page.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'words' => InventorySchema::text(),
                'kinds' => MediaSchema::someOf(MediaInput::KINDS),
                'statuses' => MediaSchema::someOf(MediaInput::STATUSES),
                'minRating' => InventorySchema::between(1, 10) + ['description' => 'Out of 10; only rated ones then.'],
                'finishedFrom' => InventorySchema::day('Finished on this day or later.'),
                'order' => InventorySchema::oneOf(MediaInput::ORDERS) + [
                    'default' => 'ADDED',
                    'description' => 'ADDED, RATING and FINISHED: the latest or highest first.',
                ],
                'first' => InventorySchema::between(1, MediaInput::MAX_PAGE) + ['default' => 20],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'entries' => InventorySchema::listOf(MediaSchema::entry()),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
        ]);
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
        return 'FindMedia';
    }

    public function useCase(): string
    {
        return FindMediaUseCase::class;
    }
}
