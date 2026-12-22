<?php

declare(strict_types=1);

namespace App\Application\ChangeRecurringAmount\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The recurring bill, the month and the new amount. */
final readonly class CheckAmount
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'recurringBillId' => BillInput::text(...),
            'fromMonth' => BillInput::month(...),
            'amount' => BillInput::amount(...),
        ], ['recurringBillId', 'fromMonth', 'amount']);
        if ($given instanceof Problem) {
            return $given;
        }

        return $given['amount'] < 0
            ? new Problem('invalid_input', 'amount must be 0 or more.')
            : new Input(['input' => $given]);
    }
}
