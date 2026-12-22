<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Media\MediaInput;

final class MediaSchema
{
    /**
     * @param list<string> $values
     * @return array<string, mixed>
     */
    public static function someOf(array $values): array
    {
        return ['type' => 'array', 'items' => InventorySchema::oneOf($values), 'minItems' => 1];
    }

    /** @return array<string, array<string, mixed>> what an entry is described by: null clears a field in a change */
    public static function fields(): array
    {
        $clearable = [
            'hungarianTitle' => InventorySchema::text('', MediaInput::MAX_TITLE),
            'englishTitle' => InventorySchema::text('', MediaInput::MAX_TITLE),
            'originalTitle' => InventorySchema::text(
                'In the original language; a Japanese one in Latin letters.',
                MediaInput::MAX_TITLE,
            ),
            'format' => self::line('Such as OVA, TV mini series, paperback.'),
            'year' => InventorySchema::between(MediaInput::FIRST_YEAR, MediaInput::LAST_YEAR),
            'creators' => [
                'type' => 'array',
                'items' => InventorySchema::text('', MediaInput::MAX_NAME),
                'maxItems' => MediaInput::MAX_LIST,
                'description' => 'All of them: directors, authors, studios, developers.',
            ],
            'links' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'site' => [
                            'type' => 'string',
                            'pattern' => MediaInput::SITE_PATTERN,
                            'description' => 'imdb, myanimelist, goodreads, steam or another short id.',
                        ],
                        'url' => InventorySchema::webAddress(),
                    ],
                    'required' => ['site', 'url'],
                    'additionalProperties' => false,
                ],
                'maxItems' => MediaInput::MAX_LIST,
                'description' => 'All of them. Only addresses you looked up, never guessed.',
            ],
            'rating' => [
                'type' => 'object',
                'properties' => [
                    'score' => InventorySchema::between(1, 10),
                    'scale' => ['type' => 'integer', 'enum' => [5, 10], 'default' => 10],
                ],
                'required' => ['score'],
                'additionalProperties' => false,
            ],
            'note' => self::line(),
            'progress' => self::line('12/24 episodes, 45 chapters, 30 hours played.'),
            'startedOn' => self::date(),
            'finishedOn' => self::date(),
            'ratedOn' => self::date(),
            'times' => InventorySchema::between(0, MediaInput::MAX_TIMES) + [
                'description' => 'How many times finished. 1 for a new entry that is finished.',
            ],
        ];

        return [
            'kind' => InventorySchema::oneOf(MediaInput::KINDS),
            'status' => InventorySchema::oneOf(MediaInput::STATUSES),
            ...array_map(static fn(array $schema): array => ['anyOf' => [$schema, ['type' => 'null']]], $clearable),
        ];
    }

    /** @return array<string, mixed> */
    public static function entry(): array
    {
        $text = InventorySchema::textOrNull();
        $list = static fn(array $items): array => ['type' => ['array', 'null'], 'items' => $items];

        return InventorySchema::record([
            'id' => $text,
            'kind' => $text,
            'title' => $text,
            'titles' => ['type' => ['object', 'null']],
            'format' => $text,
            'year' => InventorySchema::numberOrNull(),
            'creators' => $list(['type' => 'string']),
            'links' => $list(['type' => 'object']),
            'status' => $text,
            'rating' => ['type' => ['object', 'null']],
            'note' => $text,
            'progress' => $text,
            'startedOn' => $text,
            'finishedOn' => $text,
            'ratedOn' => $text,
            'times' => InventorySchema::numberOrNull(),
            'adminPath' => $text,
        ]);
    }

    /** @return array<string, mixed> */
    private static function line(string $description = ''): array
    {
        return InventorySchema::text($description, MediaInput::MAX_LINE);
    }

    /** @return array<string, mixed> */
    private static function date(): array
    {
        return [
            'type' => 'string',
            'pattern' => InventoryInput::PARTIAL_DATE_PATTERN,
            'description' => 'YYYY-MM-DD, or only YYYY-MM or YYYY.',
        ];
    }
}
