<?php

declare(strict_types=1);

namespace App\Application\Shared\Media;

use App\Application\Shared\ServiceAnswer;

final readonly class MediaAnswer
{
    private const array FIELDS = [
        'id', 'kind', 'title', 'titles', 'format', 'year', 'creators', 'links', 'status', 'rating', 'note', 'progress',
        'startedOn', 'finishedOn', 'ratedOn', 'times',
    ];

    public static function media(): ServiceAnswer
    {
        return new ServiceAnswer('media', 'Look for it with find_media before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find its current ID with find_media; one in the bin is restored in Admin.'],
        ]);
    }

    /**
     * An entry with everything a change can change.
     *
     * @param array<mixed> $entry
     * @return array<string, mixed>
     */
    public static function entry(array $entry): array
    {
        $row = [];
        foreach (self::FIELDS as $name) {
            $row[$name] = $entry[$name] ?? null;
        }
        $id = $entry['id'] ?? null;

        return $row + ['adminPath' => is_string($id) ? '/media?entry=' . rawurlencode($id) : null];
    }
}
