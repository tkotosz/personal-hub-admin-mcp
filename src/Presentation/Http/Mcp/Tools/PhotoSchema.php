<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Photos\PhotoInput;

/** The schemas the photo tools share. */
final class PhotoSchema
{
    /** @return array<string, mixed> */
    public static function moment(string $description): array
    {
        return ['type' => 'string', 'pattern' => PhotoInput::MOMENT_PATTERN, 'description' => $description];
    }

    /** @return array<string, mixed> */
    public static function near(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'latitude' => ['type' => 'number', 'minimum' => -90, 'maximum' => 90],
                'longitude' => ['type' => 'number', 'minimum' => -180, 'maximum' => 180],
                'meters' => [
                    'type' => 'number', 'minimum' => 1, 'maximum' => PhotoInput::MAX_METERS, 'default' => 1000,
                    'description' => 'At most so far from it.',
                ],
            ],
            'required' => ['latitude', 'longitude'],
            'additionalProperties' => false,
            'description' => 'Taken around a point. A photo without a position is not found by it.',
        ];
    }

    /** @return array<string, array<string, mixed>> what a list says of a photo */
    public static function fields(): array
    {
        $text = InventorySchema::textOrNull();
        $number = ['type' => ['number', 'null']];

        return [
            'id' => $text,
            'link' => $text,
            'fileName' => $text,
            'kind' => $text,
            'takenAt' => $text,
            'position' => ['type' => ['object', 'null'], 'properties' => [
                'latitude' => ['type' => 'number'], 'longitude' => ['type' => 'number'],
            ]],
            'description' => $text,
            'people' => ['type' => ['array', 'null'], 'items' => ['type' => 'string']],
            'durationSeconds' => $number,
        ];
    }

    /** @return array<string, array<string, mixed>> everything known of a photo */
    public static function allFields(): array
    {
        return [
            ...self::fields(),
            'width' => InventorySchema::numberOrNull(),
            'height' => InventorySchema::numberOrNull(),
            'camera' => InventorySchema::textOrNull(),
            'pictureShown' => ['type' => 'boolean'],
        ];
    }
}
