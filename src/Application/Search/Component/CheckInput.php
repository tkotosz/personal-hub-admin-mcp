<?php

declare(strict_types=1);

namespace App\Application\Search\Component;

use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckInput
{
    public function __invoke(Input $input): Input|Problem
    {
        $query = $input->data['query'] ?? null;
        if (!is_string($query) || trim($query) === '') {
            return new Problem('invalid_input', 'query must contain at least one non-space character.');
        }
        $first = $input->data['first'] ?? 20;
        if (!is_int($first) || $first < 1 || $first > 50) {
            return new Problem('invalid_input', 'first must be between 1 and 50.');
        }
        return $input;
    }
}
