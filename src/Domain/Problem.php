<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

final readonly class Problem implements DomainError
{
    public function __construct(public string $kind, public string $message)
    {
    }
}
