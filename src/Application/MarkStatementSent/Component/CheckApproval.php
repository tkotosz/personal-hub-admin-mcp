<?php

declare(strict_types=1);

namespace App\Application\MarkStatementSent\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The statement, the total approved and the message as sent. */
final readonly class CheckApproval
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'statementId' => BillInput::text(...),
            'approvedTotal' => BillInput::amount(...),
            'message' => BillInput::message(...),
        ], ['statementId', 'approvedTotal', 'message']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (!is_string($given['message']) || trim($given['message']) === '') {
            return new Problem('invalid_input', 'message must be the text as the owner sends it.');
        }

        return new Input([
            'id' => $given['statementId'],
            'approvedTotal' => $given['approvedTotal'],
            'message' => $given['message'],
        ]);
    }
}
