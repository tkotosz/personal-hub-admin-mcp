<?php

declare(strict_types=1);

namespace App\Application\AttachFile\Data;

/** Which file goes on what: an item, a purchase or a memory. */
final readonly class Attachment
{
    /**
     * @param 'ITEM'|'PURCHASE'|'MEMORY' $kind
     * @param string|null $role what the file is to an item or a purchase; a memory has none
     */
    public function __construct(
        public string $fileId,
        public string $kind,
        public string $targetId,
        public ?string $role,
    ) {
    }
}
