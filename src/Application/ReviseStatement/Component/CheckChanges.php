<?php

declare(strict_types=1);

namespace App\Application\ReviseStatement\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The draft, and at least one part of it to change. */
final readonly class CheckChanges
{
    public function __invoke(Input $input): Input|Problem
    {
        $statement = BillInput::given($input->data, ['statementId' => BillInput::text(...)], ['statementId']);
        if ($statement instanceof Problem) {
            return $statement;
        }
        $changes = BillInput::given($input->data, [
            'bills' => BillInput::statementBills(...),
            'lines' => BillInput::lines(...),
            'message' => BillInput::message(...),
        ]);
        if ($changes instanceof Problem) {
            return $changes;
        }

        return $changes === []
            ? new Problem('invalid_input', 'Give at least one of bills, lines or message to change.')
            : new Input(['id' => $statement['statementId'], 'input' => $changes]);
    }
}
