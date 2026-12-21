<?php

declare(strict_types=1);

namespace App\Domain;

interface Gateway
{
    /** @param array<string, mixed> $variables */
    public function execute(string $operation, array $variables): Reply|Problem;
}
