<?php

declare(strict_types=1);

namespace App\Tests\Application;

/** What the anime service answers in the tests: invented anime. */
final class AnimeReplies
{
    /** The request in words, as its operation, its field and the list it answers with. */
    public const array REQUESTS = [
        'find anime' => ['FindAnime', 'animeSearch', 'titles'],
        'make a deck' => ['MakeAnimeDeck', 'makeAnimeDeck', 'toDecide'],
    ];

    public const array MATCH = [
        'malId' => '900001', 'title' => 'Lantern Harbor', 'originalTitle' => 'Tourou no Minato', 'format' => 'tv',
        'startsOn' => '2027-01-08', 'episodes' => 12, 'score' => 7.9, 'members' => 41_000, 'source' => 'manga',
        'studios' => ['Studio Kite'], 'genres' => ['Drama'], 'isOnList' => false,
        'url' => 'https://myanimelist.net/anime/900001',
    ];

    public const array TO_DECIDE = [['malId' => '900001', 'title' => 'Lantern Harbor']];
    public const array LEFT_OUT = [
        'onList' => [['malId' => '900002', 'title' => 'Paper Comet']],
        'passed' => [['malId' => '900003', 'title' => 'Salt and Thunder']],
        'notFound' => ['900004'],
    ];
    public const array DECK = [
        'id' => 'deck/1', 'name' => 'Top 4 of winter 2027', 'source' => 'https://video.example/watch?v=top4',
        'left' => 1,
    ];
}
