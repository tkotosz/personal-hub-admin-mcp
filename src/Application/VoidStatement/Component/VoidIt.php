<?php

declare(strict_types=1);

namespace App\Application\VoidStatement\Component;

use App\Application\Shared\Bills\BillRows;
use App\Application\Shared\Bills\ChangeStatement;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The statement voided: it stays on record, its bills are free again. */
final readonly class VoidIt
{
    public function __construct(private ChangeStatement $statement)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = $this->statement->send('VoidStatement', 'voidStatement', $input->data, 'VOID');

        return $statement instanceof Problem ? $statement : new Reply([
            'receipt' => 'Voided. Its bills are free again and its month can have a new statement.',
            'statement' => BillRows::statement($statement),
        ]);
    }
}
