<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

use App\Application\Shared\ServiceAnswer;

/** How the inventory's answers on kits are read: a refusal says which line it is about, and what to do next. */
final readonly class KitAnswer
{
    public static function ofKits(): ServiceAnswer
    {
        return new ServiceAnswer('inventory', 'Look at the kit with list_kits before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find its current ID with list_kits.'],
            'NO_SUCH_ITEM' => ['not_found', 'Find the ID of the item with find_items.'],
            'KIT_CHANGED' => ['conflict', 'Read it again with list_kits and make the change in what it is now.'],
            'ALREADY_IN_KIT' => ['conflict', 'Look at the kit with list_kits.'],
        ], saysWhere: true);
    }
}
