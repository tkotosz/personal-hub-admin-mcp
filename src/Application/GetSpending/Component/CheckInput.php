<?php

declare(strict_types=1);

namespace App\Application\GetSpending\Component;

use App\Application\Shared\LocalDate;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckInput
{
    public function __invoke(Input $input): Input|Problem
    {
        if (!in_array($input->data['groupBy'] ?? null, ['CATEGORY', 'YEAR'], true)) {
            return new Problem('invalid_input', 'groupBy must be CATEGORY or YEAR.');
        }
        foreach (['from', 'to'] as $date) {
            $value = $input->data[$date] ?? null;
            if ($value !== null && !LocalDate::valid($value)) {
                return new Problem('invalid_input', "$date must be a valid YYYY-MM-DD date.");
            }
        }
        return $input;
    }
}
