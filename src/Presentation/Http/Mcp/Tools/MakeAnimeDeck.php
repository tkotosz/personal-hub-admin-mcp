<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MakeAnimeDeck\MakeAnimeDeck as MakeAnimeDeckUseCase;
use App\Application\Shared\Anime\AnimeInput;
use App\Presentation\Http\Mcp\Tool;

final class MakeAnimeDeck implements Tool
{
    public function name(): string
    {
        return 'make_anime_deck';
    }

    public function description(): string
    {
        return 'Make a deck of anime for the owner to sort through in Admin: each one goes on their list at '
            . 'MyAnimeList or is passed on. For a list the owner gives, such as a video they send. Take the malIds '
            . 'from find_anime, in the order of the list, and tell the owner which titles had no good match. The '
            . 'anime that are on their list already (onList) or that they passed on before (passed) are left out; '
            . 'deck is null when nothing is left to decide. Give the owner the link to the deck (adminPath) and what '
            . 'was left out. Each call makes another deck; only the owner takes one away.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => InventorySchema::text(
                    'Short, it is shown on a tab: Top 10 of winter 2027.',
                    AnimeInput::MAX_NAME,
                ),
                'source' => InventorySchema::webAddress('The address of the video or the page the list is from.'),
                'malIds' => InventorySchema::listOf(['type' => 'string', 'pattern' => AnimeInput::ID_PATTERN])
                    + ['minItems' => 1, 'maxItems' => AnimeInput::MAX_ANIME],
            ],
            'required' => ['name', 'malIds'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $anime = InventorySchema::listOf(InventorySchema::record(['malId' => $text, 'title' => $text]));

        return InventorySchema::record([
            'deck' => ['anyOf' => [InventorySchema::record([
                'id' => $text,
                'name' => $text,
                'source' => $text,
                'left' => InventorySchema::numberOrNull(),
                'adminPath' => $text,
            ]), ['type' => 'null']]],
            'toDecide' => $anime,
            'onList' => $anime,
            'passed' => $anime,
            'notFound' => InventorySchema::listOf(['type' => 'string']),
        ]);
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
        return 'MakeAnimeDeck';
    }

    public function useCase(): string
    {
        return MakeAnimeDeckUseCase::class;
    }
}
