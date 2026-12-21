<?php

declare(strict_types=1);

namespace App\Application\UndoMemoryChange\Component;

use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

final readonly class CheckAction
{
    public function __invoke(Input $input): Input|Problem
    {
        $action = $input->data['actionId'] ?? null;
        if (!is_string($action) || preg_match('~' . BrainMemoryId::ACTION_PATTERN . '~D', $action) !== 1) {
            return new Problem('invalid_input', 'actionId must be the plain UUID a change returned.');
        }

        return new Input(['actionId' => strtolower($action)]);
    }
}
