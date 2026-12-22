<?php

declare(strict_types=1);

namespace App\Application\DeleteMemory\Component;

use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class DeleteIt
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(BrainMemoryId $memory): Reply|Problem
    {
        $done = $this->steps->all([new MemoryStep(
            'DeleteMemory',
            'deleteBrainMemory',
            ['memoryId' => $memory->asString()],
            'deleted the memory',
        )]);

        return $done instanceof Problem ? $done : $done->reply($memory);
    }
}
