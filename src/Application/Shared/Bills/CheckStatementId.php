<?php

declare(strict_types=1);

namespace App\Application\Shared\Bills;

use App\Domain\Input;
use App\Domain\Problem;

/** The step of the tools that take a statement and nothing else. */
final readonly class CheckStatementId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, ['statementId' => BillInput::text(...)], ['statementId']);

        return $given instanceof Problem ? $given : new Input(['id' => $given['statementId']]);
    }
}
