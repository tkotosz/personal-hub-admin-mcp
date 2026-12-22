<?php

declare(strict_types=1);

namespace App\Application\Shared\Photos;

use App\Domain\Problem;

/** Photos as the tools give them. */
final readonly class PhotoRows
{
    private const array LISTED = [
        'id', 'link', 'fileName', 'kind', 'takenAt', 'position', 'description', 'people', 'durationSeconds',
    ];

    /**
     * A photo in a list.
     *
     * @param array<mixed> $photo
     * @return array<string, mixed>
     */
    public static function photo(array $photo): array
    {
        return self::fields($photo, self::LISTED);
    }

    /**
     * Everything known of a photo but its picture.
     *
     * @param array<mixed> $photo
     * @return array<string, mixed>
     */
    public static function wholePhoto(array $photo): array
    {
        return self::fields($photo, [...self::LISTED, 'width', 'height', 'camera']);
    }

    public static function unavailable(): Problem
    {
        return new Problem('unavailable', 'The photos service gave no usable answer. Try again shortly.');
    }

    /**
     * @param array<mixed> $photo
     * @param list<string> $names
     * @return array<string, mixed>
     */
    private static function fields(array $photo, array $names): array
    {
        $fields = [];
        foreach ($names as $name) {
            $fields[$name] = $photo[$name] ?? null;
        }

        return $fields;
    }
}
