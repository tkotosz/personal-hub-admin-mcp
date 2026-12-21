<?php

declare(strict_types=1);

namespace App\Application\UndoMemoryChange\Component;

use App\Application\Shared\Bounded;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryStep;
use App\Application\Shared\RunSteps;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class UndoAction
{
    public function __construct(private RunSteps $steps)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $applied = $this->steps->once(new MemoryStep('UndoMemoryChange', 'undoBrainAction', $input->data, 'undid the '
            . 'action'));
        if ($applied instanceof Problem) {
            return $applied;
        }
        $undone = $applied->payload['undone'] ?? null;
        if ($applied->actionId === null || !is_array($undone)) {
            return BrainPayload::unconfirmed(true);
        }

        return new Reply([
            'undoActionId' => $applied->actionId,
            'undone' => Bounded::row($undone, ['id', 'madeBy', 'reason', 'context', 'at', 'changedRows']),
        ]);
    }
}
