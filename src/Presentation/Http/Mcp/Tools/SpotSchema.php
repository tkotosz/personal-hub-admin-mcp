<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Spots\SpotInput;

/** The schemas the tools for ideas share. */
final class SpotSchema
{
    /** @return array<string, mixed> */
    public static function kind(string $more = ''): array
    {
        return InventorySchema::oneOf(SpotInput::KINDS) + [
            'description' => 'ROUTE is a way to go: a bike ride, a hike, a stretch of river.' . $more,
        ];
    }

    /** @return array<string, mixed> */
    public static function countryCode(string $description = 'Such as IS.'): array
    {
        return ['type' => 'string', 'pattern' => SpotInput::COUNTRY_PATTERN, 'description' => $description];
    }

    /** @return array<string, array<string, mixed>> */
    public static function position(): array
    {
        return [
            'latitude' => self::degrees(SpotInput::MAX_LATITUDE),
            'longitude' => self::degrees(SpotInput::MAX_LONGITUDE),
        ];
    }

    /** @return array<string, mixed> a point on the map */
    public static function point(): array
    {
        return [
            'type' => 'object',
            'properties' => self::position(),
            'required' => ['latitude', 'longitude'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> a video, a post or a page */
    public static function referenceGiven(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'url' => InventorySchema::webAddress('The link as the owner gave it.'),
                'title' => InventorySchema::text('The title of the video, or what it says.', SpotInput::MAX_TITLE),
            ],
            'required' => ['url'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> a spot in full */
    public static function spot(): array
    {
        $text = InventorySchema::textOrNull();
        $number = self::numberOrNull();

        return InventorySchema::record([
            'id' => $text,
            'name' => $text,
            'kind' => $text,
            'latitude' => $number,
            'longitude' => $number,
            'mapId' => $text,
            'countryCode' => $text,
            'countryName' => $text,
            'note' => $text,
            'been' => self::yesOrNull(),
            'isStarred' => self::yesOrNull(),
            'references' => InventorySchema::listOf(InventorySchema::record([
                'id' => $text,
                'url' => $text,
                'title' => $text,
                'site' => $text,
                'addedAt' => $text,
            ])),
            'route' => [
                'anyOf' => [
                    InventorySchema::record(['isExact' => self::yesOrNull(), 'meters' => $number]),
                    ['type' => 'null'],
                ],
                'description' => 'Its line, when it has one. isExact false: only straight lines between places it '
                    . 'goes through, so the way itself is longer.',
            ],
            'savedAt' => $text,
            'adminPath' => $text,
        ]);
    }

    /** @return array<string, mixed> which spot it is */
    public static function namedSpot(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'id' => $text,
            'name' => $text,
            'been' => self::yesOrNull(),
            'adminPath' => $text,
        ]);
    }

    /** @return array<string, mixed> */
    public static function numberOrNull(): array
    {
        return ['type' => ['number', 'null']];
    }

    /** @return array<string, mixed> */
    private static function yesOrNull(): array
    {
        return ['type' => ['boolean', 'null']];
    }

    /** @return array<string, mixed> */
    private static function degrees(int $most): array
    {
        return ['type' => 'number', 'minimum' => -$most, 'maximum' => $most];
    }
}
