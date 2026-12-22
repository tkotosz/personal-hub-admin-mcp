<?php

declare(strict_types=1);

namespace App\Application\CorrectBill\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The bill, and at least one field to correct. */
final readonly class CheckFields
{
    public function __invoke(Input $input): Input|Problem
    {
        $bill = BillInput::given($input->data, ['billId' => BillInput::text(...)], ['billId']);
        if ($bill instanceof Problem) {
            return $bill;
        }
        $fields = BillInput::given($input->data, [
            'provider' => BillInput::text(...),
            'type' => BillInput::type(...),
            'number' => BillInput::text(...),
            'issuedOn' => BillInput::day(...),
            'periodFrom' => BillInput::day(...),
            'periodTo' => BillInput::day(...),
            'dueOn' => BillInput::day(...),
            'kind' => BillInput::kind(...),
            'total' => BillInput::amount(...),
            'amountToPay' => BillInput::amount(...),
            'balance' => BillInput::amount(...),
            'currency' => BillInput::currency(...),
        ]);
        if ($fields instanceof Problem) {
            return $fields;
        }

        return $fields === []
            ? new Problem('invalid_input', 'Give at least one field to correct.')
            : new Input(['id' => $bill['billId'], 'input' => $fields]);
    }
}
