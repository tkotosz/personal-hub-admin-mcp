<?php

declare(strict_types=1);

namespace App\Application\Shared\Media;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;

use function Safe\preg_match;

/** What the tools take for media, checked as the media service would. */
final readonly class MediaInput
{
    public const array KINDS = ['MOVIE', 'SERIES', 'ANIME', 'MANGA', 'BOOK', 'GAME'];
    public const array STATUSES = ['FINISHED', 'IN_PROGRESS', 'PAUSED', 'DROPPED', 'WANT_TO'];
    public const array ORDERS = ['ADDED', 'TITLE', 'RATING', 'FINISHED'];
    public const array TITLES = ['hungarianTitle', 'englishTitle', 'originalTitle'];
    public const string SITE_PATTERN = '^[a-z0-9][a-z0-9-]{0,29}$';
    public const int MAX_TITLE = 300;
    public const int MAX_LINE = 500;
    public const int MAX_NAME = 200;
    public const int MAX_LIST = 30;
    public const int MAX_TIMES = 1000;
    public const int MAX_PAGE = 50;
    public const int FIRST_YEAR = 1800;
    public const int LAST_YEAR = 2200;

    /** @return array<string, callable(mixed, string): mixed> what an entry is described by */
    public static function fields(): array
    {
        $line = self::line(self::MAX_LINE);

        return [
            'kind' => InventoryInput::oneOf(self::KINDS),
            'status' => InventoryInput::oneOf(self::STATUSES),
            ...array_fill_keys(self::TITLES, self::line(self::MAX_TITLE)),
            'format' => $line,
            'year' => InventoryInput::between(self::FIRST_YEAR, self::LAST_YEAR),
            'creators' => self::creators(...),
            'links' => self::links(...),
            'rating' => self::rating(...),
            'note' => $line,
            'progress' => $line,
            'startedOn' => InventoryInput::partialDate(...),
            'finishedOn' => InventoryInput::partialDate(...),
            'ratedOn' => InventoryInput::partialDate(...),
            'times' => InventoryInput::between(0, self::MAX_TIMES),
        ];
    }

    /**
     * @param list<string> $allowed
     * @return callable(mixed, string): (list<string>|Problem)
     */
    public static function someOf(array $allowed): callable
    {
        return static fn(mixed $value, string $name): array|Problem =>
            is_array($value) && $value !== [] && array_diff(self::strings($value), $allowed) === []
                && count(self::strings($value)) === count($value)
                ? self::strings($value)
                : new Problem('invalid_input', "$name must be a list of " . implode(', ', $allowed) . '.');
    }

    /** @return callable(mixed, string): (string|Problem) */
    private static function line(int $longest): callable
    {
        return static fn(mixed $value, string $name): string|Problem =>
            is_string($value) && trim($value) !== '' && mb_strlen($value, 'UTF-8') <= $longest
                && !str_contains($value, "\n")
                ? $value
                : new Problem('invalid_input', "$name must be one line of 1 to $longest characters.");
    }

    /** @return list<string>|Problem */
    private static function creators(mixed $value, string $name): array|Problem
    {
        $names = is_array($value) ? self::strings($value) : [];
        $fit = array_filter(
            $names,
            static fn(string $one): bool => trim($one) !== '' && mb_strlen($one, 'UTF-8') <= self::MAX_NAME,
        );

        return is_array($value) && count($fit) === count($value) && count($value) <= self::MAX_LIST
            ? $names
            : new Problem('invalid_input', "$name must be a list of at most " . self::MAX_LIST . ' names, each 1 to '
                . self::MAX_NAME . ' characters.');
    }

    /** @return list<array{site: string, url: string}>|Problem */
    private static function links(mixed $value, string $name): array|Problem
    {
        $refused = new Problem('invalid_input', "$name must be a list of at most " . self::MAX_LIST . ' links, each '
            . 'with its site, a short id such as imdb, and its url, an http or https address.');
        if (!is_array($value) || count($value) > self::MAX_LIST) {
            return $refused;
        }
        $links = [];
        foreach ($value as $link) {
            $site = is_array($link) ? $link['site'] ?? null : null;
            $url = InventoryInput::webAddress(is_array($link) ? $link['url'] ?? null : null, 'url');
            if (
                !is_string($site) || preg_match('~' . self::SITE_PATTERN . '~D', $site) !== 1
                || $url instanceof Problem
            ) {
                return $refused;
            }
            $links[] = ['site' => $site, 'url' => $url];
        }

        return $links;
    }

    /** @return array{score: int, scale: int}|Problem */
    private static function rating(mixed $value, string $name): array|Problem
    {
        $score = is_array($value) ? $value['score'] ?? null : null;
        $scale = is_array($value) ? $value['scale'] ?? 10 : null;

        return is_int($score) && ($scale === 5 || $scale === 10) && $score >= 1 && $score <= $scale
            ? ['score' => $score, 'scale' => $scale]
            : new Problem('invalid_input', "$name needs a score, a whole number from 1 to its scale: 10, or 5 when "
                . 'given.');
    }

    /**
     * @param array<mixed> $values
     * @return list<string>
     */
    private static function strings(array $values): array
    {
        return array_values(array_filter($values, is_string(...)));
    }
}
