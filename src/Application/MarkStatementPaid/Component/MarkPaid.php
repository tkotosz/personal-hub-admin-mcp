<?php

declare(strict_types=1);

namespace App\Application\MarkStatementPaid\Component;

use App\Application\Shared\Bills\BillRows;
use App\Application\Shared\Bills\ChangeStatement;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The statement marked paid. */
final readonly class MarkPaid
{
    public function __construct(private ChangeStatement $statement)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = $this->statement->send('MarkStatementPaid', 'markStatementPaid', $input->data, 'PAID');

        return $statement instanceof Problem ? $statement : new Reply([
            'receipt' => 'Marked paid.',
            'statement' => BillRows::statement($statement),
        ]);
    }
}
