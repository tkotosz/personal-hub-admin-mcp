<?php

declare(strict_types=1);

namespace App\Infrastructure;

final readonly class Correlation
{
    public string $id;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(16));
    }
}
