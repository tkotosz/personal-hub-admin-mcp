<?php

declare(strict_types=1);

namespace App\Application\Shared\Files;

use App\Domain\Problem;

use function Safe\preg_match;

/** What the tools take for files, checked as the files service would. */
final readonly class FileInput
{
    public const array ROLES = ['RECEIPT', 'WARRANTY', 'MANUAL', 'PHOTO', 'OTHER'];
    public const string MEDIA_TYPE_PATTERN = '^[A-Za-z0-9!#$&^_.+-]+/[A-Za-z0-9!#$&^_.+-]+$';
    public const int MAX_NAME = 200;
    public const int MAX_ID = 200;
    public const int MAX_PATH = 1024;
    /** Where uploads arrive: nothing stays there. */
    public const string INBOX = 'inbox/';

    /** A name alone, without folders. */
    public static function name(mixed $value, string $name): string|Problem
    {
        return is_string($value) && mb_strlen($value, 'UTF-8') <= self::MAX_NAME
            && !str_contains($value, '/') && self::isPath($value)
            ? $value
            : new Problem('invalid_input', "$name must be a file name of at most " . self::MAX_NAME
                . ' characters, without folders.');
    }

    /** A folder and a name, at least. */
    public static function path(mixed $value, string $name): string|Problem
    {
        return is_string($value) && str_contains($value, '/') && self::isPath($value)
            ? $value
            : new Problem('invalid_input', "$name must be a full path with a folder, such as "
                . 'documents/2026/invoice.pdf, without a / at its start or end.');
    }

    /** A folder, or one below it. */
    public static function folder(mixed $value, string $name): string|Problem
    {
        return is_string($value) && self::isPath($value)
            ? $value
            : new Problem('invalid_input', "$name must be a folder, such as documents/2026, without a / at its "
                . 'start or end.');
    }

    public static function mediaType(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::MEDIA_TYPE_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a media type, such as application/pdf.");
    }

    private static function isPath(string $value): bool
    {
        return strlen($value) <= self::MAX_PATH
            && preg_match('/[\x00-\x1f\x7f]/', $value) === 0
            && array_intersect(explode('/', $value), ['', '.', '..']) === [];
    }
}
