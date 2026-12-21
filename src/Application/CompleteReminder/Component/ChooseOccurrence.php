<?php

declare(strict_types=1);

namespace App\Application\CompleteReminder\Component;

use App\Application\Shared\ReminderChange;
use App\Domain\Input;
use App\Domain\Problem;

final class ChooseOccurrence
{
    public function __invoke(Input $input): ReminderChange|Problem
    {
        return ReminderChange::occurrence($input->data, null);
    }
}
