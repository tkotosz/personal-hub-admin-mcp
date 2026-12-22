<?php

declare(strict_types=1);

namespace App\Application\Remember\Component;

use App\Application\Remember\Data\AuthoredNote;
use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class PrepareNote
{
    public function __invoke(Input $input): AuthoredNote|Problem
    {
        $memory = BrainMemoryId::fromAnyMind($input->data['memoryId'] ?? null);

        return $memory instanceof Problem ? $memory : AuthoredNote::from($memory, $input->data['text'] ?? null);
    }
}
