<?php
declare(strict_types=1);

namespace App\Tools;

use App\ToolError;

final class BrainMemoryId
{
    public const string OWNER_PATTERN = '^owner/[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$';

    public static function isOwner(mixed $id): bool
    {
        return is_string($id) && preg_match('~'.self::OWNER_PATTERN.'~D', $id) === 1;
    }

    public static function requireOwner(mixed $id): string
    {
        if (!self::isOwner($id)) {
            throw new ToolError('invalid_input', 'Use the exact owner/<uuid> memory ID.');
        }
        return strtolower($id);
    }
}
