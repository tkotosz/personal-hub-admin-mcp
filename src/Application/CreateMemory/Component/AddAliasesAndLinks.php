<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Component;

use App\Application\CreateMemory\Data\Created;
use App\Application\Shared\MemoryFields;
use App\Application\Shared\RunSteps;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class AddAliasesAndLinks
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(Created $created): Reply|Problem
    {
        $done = $this->steps->all(
            MemoryFields::extensions($created->memory, $created->aliases, $created->links),
            [$created->step],
        );

        return $done instanceof Problem ? $done : $done->reply($created->memory);
    }
}
