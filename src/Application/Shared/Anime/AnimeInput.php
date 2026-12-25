<?php

declare(strict_types=1);

namespace App\Application\Shared\Anime;

use App\Domain\Problem;

use function Safe\preg_match;

/** What the anime tools are given, checked before anything is sent to the anime service. */
final readonly class AnimeInput
{
    public const string ID_PATTERN = '^[1-9][0-9]{0,8}$';
    public const int MAX_TITLES = 25;
    public const int MAX_ANIME = 50;
    public const int MAX_NAME = 100;

    public static function malId(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('/' . self::ID_PATTERN . '/D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a malId from find_anime, such as \"52991\".");
    }
}
