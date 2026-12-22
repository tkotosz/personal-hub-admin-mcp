<?php

declare(strict_types=1);

namespace App\Application\CancelReminder\Component;

use App\Application\Shared\ReminderChange;
use App\Domain\Input;
use App\Domain\Problem;

final class ChooseReminder
{
    public function __invoke(Input $input): ReminderChange|Problem
    {
        return ReminderChange::cancel($input->data);
    }
}
