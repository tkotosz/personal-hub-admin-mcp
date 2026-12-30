<?php

declare(strict_types=1);

namespace App\Application\Shared\Spots;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;

use function Safe\preg_match;

/** What the tools for places to visit are given, checked before anything is sent to the explore service. */
final readonly class SpotInput
{
    public const array KINDS = [
        'WATERFALL', 'WATER', 'BEACH', 'MOUNTAIN', 'VIEWPOINT', 'GORGE', 'CAVE', 'NATURE', 'TOWN', 'CASTLE', 'SIGHT',
        'FOOD', 'STAY', 'ACTIVITY', 'OTHER',
    ];
    /** A place in OpenStreetMap. */
    public const string MAP_ID_PATTERN = '^(node|way|relation)/[1-9][0-9]{0,18}$';
    public const string COUNTRY_PATTERN = '^[A-Z]{2}$';
    public const int MAX_NAME = 200;
    public const int MAX_NOTE = 2000;
    public const int MAX_TITLE = 300;
    public const int MAX_QUERY = 200;
    public const int MAX_REFERENCES = 20;
    public const int MAX_LATITUDE = 90;
    public const int MAX_LONGITUDE = 180;

    /** @return callable(mixed, string): (int|float|Problem) */
    public static function degrees(int $most): callable
    {
        return static fn(mixed $value, string $name): int|float|Problem =>
            (is_int($value) || is_float($value)) && abs($value) <= $most
                ? $value
                : new Problem('invalid_input', "$name must be a number from -$most to $most.");
    }

    public static function mapId(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::MAP_ID_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be the mapId of a place from find_on_map, such as way/123.");
    }

    public static function countryCode(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::COUNTRY_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a country code of two capital letters, such as IS.");
    }

    /**
     * A video, a post or a page about a spot.
     *
     * @return array<string, mixed>|Problem
     */
    public static function reference(mixed $value, string $name): array|Problem
    {
        $reference = InventoryInput::given(is_array($value) ? $value : [], [
            'url' => InventoryInput::webAddress(...),
            'title' => InventoryInput::text(self::MAX_TITLE),
        ], ['url']);

        return $reference instanceof Problem
            ? new Problem($reference->kind, "$name: {$reference->message}")
            : $reference;
    }
}
