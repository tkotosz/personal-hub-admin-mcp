<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\BrainMemoryId;
use App\Domain\Reply;

/** The steps of one tool call, all carried out. */
final readonly class Done
{
    /** @param list<Applied> $steps */
    public function __construct(public array $steps)
    {
    }

    public function reply(BrainMemoryId $memory): Reply
    {
        $actions = [];
        $steps = [];
        foreach ($this->steps as $step) {
            $steps[] = ['what' => $step->what, 'actionId' => $step->actionId];
            if ($step->actionId !== null) {
                $actions[] = $step->actionId;
            }
        }

        return new Reply([
            'memoryId' => $memory->asString(),
            'adminPath' => '/brain/memories/' . $memory->asString(),
            'actionIds' => $actions,
            'steps' => $steps,
        ]);
    }
}
