<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Component;

use App\Application\CreateMemory\Data\Created;
use App\Application\CreateMemory\Data\NewMemory;
use App\Application\Shared\Applied;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;

final readonly class MakeMemory
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(NewMemory $new): Created|Problem
    {
        $applied = $this->steps->once(new MemoryStep('CreateMemory', 'createBrainMemory', $new->input, 'created the '
            . 'memory'));
        if ($applied instanceof Problem) {
            return $applied;
        }
        $memory = $applied->payload['memory'] ?? null;
        $id = BrainMemoryId::fromAnyMind(is_array($memory) ? $memory['id'] ?? null : null);
        if ($id instanceof Problem || $applied->actionId === null) {
            return BrainPayload::unconfirmed(true);
        }

        return new Created(
            $id,
            new Applied("created memory {$id->asString()}", $applied->actionId, $applied->payload),
            $new->aliases,
            $new->links,
        );
    }
}
