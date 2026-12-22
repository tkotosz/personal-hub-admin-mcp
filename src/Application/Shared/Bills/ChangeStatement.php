<?php

declare(strict_types=1);

namespace App\Application\Shared\Bills;

use App\Domain\Gateway;
use App\Domain\Problem;

/** One change to a statement, sent once, and the statement as the service answers it. */
final readonly class ChangeStatement
{
    public function __construct(private Gateway $gateway)
    {
    }

    /**
     * @param array<string, mixed> $variables
     * @param string $status the status the statement has once changed: another one is not confirmed
     * @return array<mixed>|Problem
     */
    public function send(string $operation, string $field, array $variables, string $status): array|Problem
    {
        $statement = BillAnswer::changed($this->gateway->execute($operation, $variables), $field, 'statement');
        if ($statement instanceof Problem) {
            return $statement;
        }

        return ($statement['status'] ?? null) === $status ? $statement : BillAnswer::uncertain();
    }
}
