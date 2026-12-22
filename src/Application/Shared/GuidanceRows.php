<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** The rows of `brainGuidance`, read: only rows that hold what the operation asked for. */
final readonly class GuidanceRows
{
    /** Where the owner reads and approves guidance. */
    public const string ADMIN_PATH = '/mind';

    /**
     * The rows, or null when one is not a row of guidance: nothing is guessed about what guides.
     *
     * @return list<array{memoryId: string, waits: bool, inForce: array<string, mixed>|null, row: array<mixed>}>|null
     */
    public static function read(mixed $rows): ?array
    {
        if (!is_array($rows) || !array_is_list($rows)) {
            return null;
        }
        $read = [];
        foreach ($rows as $row) {
            $id = is_array($row) ? $row['memoryId'] ?? null : null;
            $waits = is_array($row) ? $row['waits'] ?? null : null;
            $inForce = is_array($row) ? $row['inForce'] ?? null : null;
            if (!is_array($row) || !is_string($id) || !is_bool($waits)) {
                return null;
            }
            $text = $inForce === null ? null : self::text($inForce);
            if ($inForce !== null && $text === null) {
                return null;
            }
            $read[] = ['memoryId' => $id, 'waits' => $waits, 'inForce' => $text, 'row' => $row];
        }
        return $read;
    }

    /** @return array<string, mixed>|null a text of guidance: its name and what else was asked for */
    public static function text(mixed $text): ?array
    {
        if (!is_array($text) || !is_string($text['name'] ?? null)) {
            return null;
        }
        return array_intersect_key($text, ['name' => 1, 'appliesWhen' => 1, 'why' => 1, 'text' => 1]);
    }
}
