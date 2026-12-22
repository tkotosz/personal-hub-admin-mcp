<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Component;

use App\Application\CreateMemory\Data\Created;
use App\Application\Shared\RunSteps;
use App\Domain\Problem;
use App\Domain\Reply;

/** Its notes, other names, links and references, one by one. */
final readonly class AddItsParts
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(Created $created): Reply|Problem
    {
        $done = $this->steps->all($created->additions->steps($created->memory), [$created->step]);

        return $done instanceof Problem ? $done : $done->reply($created->memory);
    }
}
