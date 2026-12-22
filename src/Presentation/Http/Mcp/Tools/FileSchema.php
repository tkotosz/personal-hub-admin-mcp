<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

final class FileSchema
{
    /** @return array<string, mixed> which file it is, and where Admin shows it */
    public static function file(): array
    {
        $text = ['type' => 'string'];

        return InventorySchema::record(['id' => $text, 'name' => $text, 'path' => $text, 'adminPath' => $text]);
    }
}
