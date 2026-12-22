<?php

declare(strict_types=1);

namespace App\Application\MarkStatementSent\Component;

use App\Application\Shared\Bills\BillRows;
use App\Application\Shared\Bills\ChangeStatement;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The statement marked sent: no link is made and nothing goes to anyone. */
final readonly class MarkSent
{
    public function __construct(private ChangeStatement $statement)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = $this->statement->send('MarkStatementSent', 'markStatementSent', $input->data, 'SENT');

        return $statement instanceof Problem ? $statement : new Reply([
            'receipt' => 'Marked sent. This made no link and sent nothing to anyone: the owner sends the message, '
                . 'share_statement makes the link.',
            'statement' => BillRows::statement($statement),
        ]);
    }
}
