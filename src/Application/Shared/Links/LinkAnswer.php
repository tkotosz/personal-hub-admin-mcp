<?php

declare(strict_types=1);

namespace App\Application\Shared\Links;

use App\Application\Shared\ServiceAnswer;

/** What the shares service answers about the public links to files. */
final readonly class LinkAnswer
{
    /** Where Admin lists the links. */
    public const string ADMIN_PATH = '/shares';

    public static function shares(): ServiceAnswer
    {
        return new ServiceAnswer('shares', 'Look at the links in Admin at ' . self::ADMIN_PATH . ' before retrying.', [
            'NOT_FOUND' => ['not_found', 'Find the file\'s current ID with search (services: files), and look '
                . 'at the links in Admin at ' . self::ADMIN_PATH . '.'],
            'NOT_HTML' => ['invalid_input', 'Upload the page with the media type text/html, or share it as a file in '
                . 'Admin.'],
            'NOT_ACTIVE' => ['conflict', 'Make a new link, and tell the owner that its address is another one.'],
            'FILES_UNAVAILABLE' => ['unavailable', 'Try again shortly.'],
        ]);
    }

    /**
     * @param array<mixed> $share
     * @return array{shareId: string, url: string, fileName: string}|null null when it is no link one can use
     */
    public static function row(array $share): ?array
    {
        $id = $share['id'] ?? null;
        $url = $share['url'] ?? null;
        $name = $share['fileName'] ?? null;

        return is_string($id) && is_string($url) && is_string($name)
            ? ['shareId' => $id, 'url' => $url, 'fileName' => $name]
            : null;
    }
}
