<?php

declare(strict_types=1);

namespace App\Application\Shared\Anime;

use App\Application\Shared\ServiceAnswer;

/** How the anime service's answers are read: a refusal says what to do next. */
final readonly class AnimeAnswer
{
    public static function anime(): ServiceAnswer
    {
        return new ServiceAnswer('anime', 'Ask the owner to look at /anime in Admin before trying again.', [
            'NOT_CONNECTED' => [
                'unavailable',
                'Ask the owner to connect MyAnimeList, or to let the anime service use it, in Admin: /connections',
            ],
            'UNAVAILABLE' => ['unavailable', 'Try again later.'],
        ]);
    }
}
