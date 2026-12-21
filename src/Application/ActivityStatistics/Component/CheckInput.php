<?php

declare(strict_types=1);

namespace App\Application\ActivityStatistics\Component;

use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckInput
{
    public function __invoke(Input $input): Input|Problem
    {
        if (!in_array($input->data['groupBy'] ?? null, ['YEAR', 'MONTH', 'WEEK', 'SPORT', 'ALL'], true)) {
            return new Problem('invalid_input', 'groupBy must be YEAR, MONTH, WEEK, SPORT or ALL.');
        }
        return $input;
    }
}
