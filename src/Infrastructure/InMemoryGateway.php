<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final class InMemoryGateway implements Gateway
{
    /** @var array<string, Reply|Problem> what an operation answers, every time */
    public array $answers = [];

    /** @var array<string, list<Reply|Problem>> answers given in turn, before the fixed ones,
        for an operation called more than once */
    public array $queue = [];

    /** @var array<string, mixed> the variables of the last call */
    public array $variables = [];

    /** @var list<array{string, array<string, mixed>}> every call: the operation and its variables */
    public array $calls = [];

    public function execute(string $operation, array $variables): Reply|Problem
    {
        $this->variables = $variables;
        $this->calls[] = [$operation, $variables];
        $queued = $this->queue[$operation] ?? [];
        $next = array_shift($queued);
        $this->queue[$operation] = $queued;

        return $next ?? $this->answers[$operation] ?? new Problem('unavailable', 'No response configured.');
    }
}
