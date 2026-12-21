<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final class InMemoryGateway implements Gateway
{
    /** @var array<string, Reply|Problem> */
    public array $answers = [];

    /** @var array<string, mixed> */
    public array $variables = [];

    public function execute(string $operation, array $variables): Reply|Problem
    {
        $this->variables = $variables;
        return $this->answers[$operation] ?? new Problem('unavailable', 'No response configured.');
    }
}
