<?php

declare(strict_types=1);

namespace App\Application\GetSpending\Component;

use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

final readonly class CheckInput
{
    public function __invoke(Input $input): Input|Problem
    {
        if (!in_array($input->data['groupBy'] ?? null, ['CATEGORY', 'YEAR'], true)) {
            return new Problem('invalid_input', 'groupBy must be CATEGORY or YEAR.');
        }
        foreach (['from', 'to'] as $date) {
            $value = $input->data[$date] ?? null;
            if (
                $value !== null && (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1
                || !checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)))
            ) {
                return new Problem('invalid_input', "$date must be a valid YYYY-MM-DD date.");
            }
        }
        return $input;
    }
}
