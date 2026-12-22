<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Data;

use App\Application\Shared\Applied;
use App\Domain\BrainMemoryId;

/** The coupon in Brain, with what was done for it; its reminder comes next. */
final readonly class SavedCoupon
{
    /**
     * @param array<string, mixed> $properties
     * @param list<Applied> $done
     */
    public function __construct(
        public BrainMemoryId $id,
        public string $title,
        public string $validFrom,
        public string $validTo,
        public array $properties,
        public bool $alreadyThere,
        public array $done,
    ) {
    }
}
