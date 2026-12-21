<?php

declare(strict_types=1);

namespace App\Application\GetContext\Component;

use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class SelectOwnerMemory
{
    public function __invoke(Input $input): BrainMemoryId|Problem
    {
        return BrainMemoryId::from($input->data['memoryId'] ?? null);
    }
}
