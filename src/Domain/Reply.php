<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Reply
{
    /**
     * @param array<string, mixed> $data
     * @param string|null $picture a WebP in Base64, to be seen beside the data
     */
    public function __construct(public array $data, public ?string $picture = null)
    {
    }
}
