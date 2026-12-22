<?php

declare(strict_types=1);

namespace App\Application\Shared\Files;

use App\Application\Shared\ServiceAnswer;

final readonly class FileAnswer
{
    private const string FIND = 'Find its current ID with search (services: files).';

    public static function files(): ServiceAnswer
    {
        return new ServiceAnswer('files', 'Look for the file with search before trying again.', [
            'NOT_FOUND' => ['not_found', self::FIND],
            'CONFLICT' => ['conflict', 'Choose another name, or ask the owner which of the two to keep.'],
        ]);
    }

    /** Where Admin shows a file. */
    public static function adminPath(string $id, string $path): string
    {
        $folder = substr($path, 0, (int) strrpos($path, '/'));

        return '/browse?path=' . rawurlencode($folder) . '&file=' . rawurlencode($id);
    }
}
