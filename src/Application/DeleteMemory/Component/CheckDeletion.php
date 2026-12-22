<?php

declare(strict_types=1);

namespace App\Application\DeleteMemory\Component;

use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckDeletion
{
    public function __invoke(Input $input): BrainMemoryId|Problem
    {
        return BrainMemoryId::fromAnyMind($input->data['memoryId'] ?? null);
    }
}
