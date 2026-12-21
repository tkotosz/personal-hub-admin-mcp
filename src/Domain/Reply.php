<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Reply
{
    /** @param array<string, mixed> $data */
    public function __construct(public array $data)
    {
    }
}
