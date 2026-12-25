<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Component;

use App\Application\Shared\Anime\AnimeAnswer;
use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** Each title with the anime that may be meant by it. */
final readonly class SearchTitles
{
    private const array MATCH = [
        'malId', 'title', 'originalTitle', 'format', 'startsOn', 'episodes', 'score', 'members', 'source', 'studios',
        'genres', 'isOnList', 'url',
    ];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $titles = AnimeAnswer::anime()->read(
            $this->gateway->execute('FindAnime', $input->data),
            'animeSearch',
            'titles',
        );

        return $titles instanceof Problem ? $titles : new Reply(['titles' => array_map(
            static fn(array $title): array => [
                'title' => $title['title'] ?? null,
                'matches' => array_map(
                    static fn(array $match): array => Fields::only($match, self::MATCH),
                    InventoryAnswer::rows($title['matches'] ?? null) ?? [],
                ),
            ],
            InventoryAnswer::rows($titles) ?? [],
        )]);
    }
}
