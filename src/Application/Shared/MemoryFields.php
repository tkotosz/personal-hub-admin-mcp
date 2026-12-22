<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\BrainMemoryId;
use App\Domain\Problem;

use function Safe\json_encode;
use function Safe\preg_match;

/** The fields of a memory as the tools take them, checked before anything is sent to the brain. */
final readonly class MemoryFields
{
    public const array KINDS = [
        'NOTE', 'PLACE', 'CONTEXT', 'TOPIC', 'ACTIVITY', 'MAIL', 'PERSON', 'CONTRACT', 'ORGANIZATION',
    ];

    /** The kinds create_memory makes; a mail never becomes a bookmark, which needs its page's address. */
    public const array KINDS_TO_MAKE = [...self::KINDS, 'BOOKMARK'];

    /** `merged_into` is only made by a merge. */
    public const array LINK_TYPES = ['RELATED', 'PART_OF', 'REPLACED_BY', 'CAME_FROM', 'ABOUT', 'WITH'];

    public const string MOMENT_PATTERN =
        '^[0-9]{4}-[0-9]{2}-[0-9]{2}(T[0-9]{2}:[0-9]{2}(:[0-9]{2}(\.[0-9]{1,9})?)?(Z|[+-][0-9]{2}:[0-9]{2}))?$';

    public const int MAX_TITLE = 500;
    public const int MAX_ORIGIN = 1000;
    /** What the core shows of it: longer would be cut there. */
    public const int MAX_APPLIES_WHEN = 200;
    public const int MAX_ALIAS = 200;
    public const int MAX_NOTE = 4000;
    public const int MAX_ADDRESS = 2000;
    public const int MAX_ITEMS = 10;
    public const int MAX_PROPERTIES = 10000;

    /** @return non-empty-string|Problem */
    public static function text(mixed $value, string $name, int $max): string|Problem
    {
        if (!is_string($value) || trim($value) === '' || mb_strlen($value, 'UTF-8') > $max) {
            return new Problem('invalid_input', "$name must be 1 to $max characters, not only spaces.");
        }

        return $value;
    }

    public static function moment(mixed $value, string $name): string|Problem
    {
        if (!is_string($value) || preg_match('~' . self::MOMENT_PATTERN . '~D', $value) !== 1) {
            return new Problem(
                'invalid_input',
                "$name must be ISO 8601: a day (2026-12-20) or a day and time with its offset"
                    . ' (2026-12-20T10:00:00+01:00).',
            );
        }

        return $value;
    }

    /** @return array<string, mixed>|Problem */
    public static function properties(mixed $value): array|Problem
    {
        if (!is_array($value) || $value === [] || array_is_list($value)) {
            return new Problem('invalid_input', 'properties must be a JSON object with at least one property.');
        }
        if (strlen(json_encode($value)) > self::MAX_PROPERTIES) {
            return new Problem('invalid_input', 'properties may be at most ' . self::MAX_PROPERTIES . ' bytes of '
                . 'JSON.');
        }
        /** @var array<string, mixed> $value */

        return $value;
    }

    /** @return list<string>|Problem */
    public static function aliases(mixed $value, string $name): array|Problem
    {
        return self::texts($value, $name, self::MAX_ALIAS);
    }

    /** @return list<string>|Problem a list of texts, each at most so long */
    public static function texts(mixed $value, string $name, int $max): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of at most " . self::MAX_ITEMS . ' texts.');
        }
        $texts = [];
        foreach ($value as $text) {
            $checked = self::text($text, "each of $name", $max);
            if ($checked instanceof Problem) {
                return $checked;
            }
            $texts[] = $checked;
        }

        return $texts;
    }

    /** @return string|Problem the ID of a memory that something happened in */
    public static function place(mixed $value): string|Problem
    {
        $memory = BrainMemoryId::fromAnyMind($value);

        return $memory instanceof Problem ? $memory : $memory->asString();
    }

    /** @return list<string>|Problem IDs of a memory's notes */
    public static function noteIds(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of at most " . self::MAX_ITEMS . ' note IDs.');
        }
        $ids = [];
        foreach ($value as $given) {
            // a note's ID is written as its memory's: the mind and a UUID
            $id = BrainMemoryId::fromAnyMind($given);
            if ($id instanceof Problem) {
                return new Problem('invalid_input', "Each of $name needs a note ID as read_memory gives it.");
            }
            $ids[] = $id->asString();
        }

        return $ids;
    }

    /** @return list<array{noteId: string, text: string}>|Problem notes with their new text */
    public static function noteTexts(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value)) {
            return new Problem('invalid_input', "$name must be a list of notes, each with noteId and text.");
        }
        $field = static fn(string $name): array => array_map(
            static fn(mixed $row): mixed => is_array($row) ? $row[$name] ?? null : null,
            $value,
        );
        $ids = self::noteIds($field('noteId'), $name);
        $texts = self::texts($field('text'), $name, self::MAX_NOTE);
        if ($ids instanceof Problem) {
            return $ids;
        }
        if ($texts instanceof Problem) {
            return $texts;
        }

        return array_map(
            static fn(string $id, string $text): array => ['noteId' => $id, 'text' => $text],
            $ids,
            $texts,
        );
    }

    /** @return list<array{memoryId: string, type: string}>|Problem */
    public static function links(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > self::MAX_ITEMS) {
            return new Problem('invalid_input', "$name must be a list of at most " . self::MAX_ITEMS . ' links.');
        }
        $links = [];
        foreach ($value as $link) {
            $memory = BrainMemoryId::fromAnyMind(is_array($link) ? $link['memoryId'] ?? null : null);
            $type = is_array($link) ? $link['type'] ?? null : null;
            if ($memory instanceof Problem || !is_string($type) || !in_array($type, self::LINK_TYPES, true)) {
                return new Problem(
                    'invalid_input',
                    "Each of $name needs a memoryId (owner/<uuid> or claude/<uuid>) and a type, one of "
                        . implode(', ', self::LINK_TYPES) . '.',
                );
            }
            $links[] = ['memoryId' => $memory->asString(), 'type' => $type];
        }

        return $links;
    }
}
