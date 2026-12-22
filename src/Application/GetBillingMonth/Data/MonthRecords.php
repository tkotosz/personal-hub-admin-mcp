<?php

declare(strict_types=1);

namespace App\Application\GetBillingMonth\Data;

/** The records a month's run is put together from, as the bills service lists them. */
final readonly class MonthRecords
{
    /**
     * @param list<array<mixed>> $properties
     * @param list<array<mixed>> $waiting bills not passed on yet
     * @param list<array<mixed>> $problems bills without a place, or not read
     * @param list<array<mixed>> $statements the latest month first
     * @param bool $moreBills whether a list of bills was longer than one page
     * @param bool $moreStatements whether there are older statements
     */
    public function __construct(
        public string $month,
        public array $properties,
        public array $waiting,
        public array $problems,
        public array $statements,
        public bool $moreBills,
        public bool $moreStatements,
    ) {
    }
}
