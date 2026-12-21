<?php

declare(strict_types=1);

namespace App\Application\GetAgenda\Component;

use App\Application\Shared\LocalDate;
use App\Domain\Input;
use App\Domain\Problem;
use DateTimeZone;
use Safe\DateTimeImmutable;

final readonly class ListOccurrences
{
    public function __construct(private DateTimeZone $zone)
    {
    }

    public function __invoke(Input $input): Input|Problem
    {
        $from = $input->data['from'] ?? null;
        $to = $input->data['to'] ?? null;
        if (!LocalDate::valid($from) || !LocalDate::valid($to)) {
            return new Problem('invalid_input', 'from and to must be valid YYYY-MM-DD dates.');
        }
        $start = new DateTimeImmutable($from, $this->zone);
        $end = new DateTimeImmutable($to, $this->zone);
        if ($end < $start || $start->diff($end)->days > 366) {
            return new Problem('invalid_input', 'The end date must be 0 to 366 days after the start.');
        }
        $first = $input->data['first'] ?? 20;
        if (!is_int($first) || $first < 1 || $first > 100) {
            return new Problem('invalid_input', 'first must be between 1 and 100.');
        }
        return new Input(['from' => $from, 'to' => $to, 'first' => $first, 'after' => $input->data['after'] ?? null]);
    }
}
