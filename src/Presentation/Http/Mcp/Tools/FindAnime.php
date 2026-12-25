<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindAnime\FindAnime as FindAnimeUseCase;
use App\Application\Shared\Anime\AnimeInput;
use App\Presentation\Http\Mcp\Tool;

final class FindAnime implements Tool
{
    public function name(): string
    {
        return 'find_anime';
    }

    public function description(): string
    {
        return 'Which anime are meant by some titles, such as those of a video or an article: for each title at most '
            . 'five from MyAnimeList, the likeliest first, with whether it is on the owner\'s list there. The search '
            . 'always gives something that sounds alike, so check each match against what is known of the anime '
            . '(year, season, format, studio) and never take the first one blindly: of a later season take that '
            . 'season. A title needs 3 characters. Without a good match try its original or its English title. For '
            . 'what the owner watched and rated, use find_media.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'titles' => InventorySchema::listOf(InventorySchema::text())
                    + ['minItems' => 1, 'maxItems' => AnimeInput::MAX_TITLES],
            ],
            'required' => ['titles'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = InventorySchema::numberOrNull();
        $texts = ['type' => ['array', 'null'], 'items' => ['type' => 'string']];

        return InventorySchema::record(['titles' => InventorySchema::listOf(InventorySchema::record([
            'title' => $text,
            'matches' => InventorySchema::listOf(InventorySchema::record([
                'malId' => $text,
                'title' => $text,
                'originalTitle' => $text,
                'format' => $text,
                'startsOn' => $text + ['description' => 'A day, or only a month or a year.'],
                'episodes' => $number,
                'score' => ['type' => ['number', 'null']],
                'members' => $number + ['description' => 'How many people have it on their list.'],
                'source' => $text,
                'studios' => $texts,
                'genres' => $texts,
                'isOnList' => ['type' => ['boolean', 'null']],
                'url' => $text,
            ])),
        ]))]);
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
        return 'FindAnime';
    }

    public function useCase(): string
    {
        return FindAnimeUseCase::class;
    }
}
