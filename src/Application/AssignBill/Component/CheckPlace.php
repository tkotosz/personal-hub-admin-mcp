<?php

declare(strict_types=1);

namespace App\Application\AssignBill\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The bill, and exactly one place for it. */
final readonly class CheckPlace
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'billId' => BillInput::text(...),
            'propertyId' => BillInput::text(...),
            'personal' => BillInput::flag(...),
        ], ['billId']);
        if ($given instanceof Problem) {
            return $given;
        }

        return isset($given['propertyId']) === (($given['personal'] ?? false) === true)
            ? new Problem('invalid_input', 'Give exactly one of propertyId or personal: true.')
            : new Input(['input' => $given]);
    }
}
