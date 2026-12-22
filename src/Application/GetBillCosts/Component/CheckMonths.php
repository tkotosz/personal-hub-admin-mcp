<?php

declare(strict_types=1);

namespace App\Application\GetBillCosts\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The first and last month, and how to group them. */
final readonly class CheckMonths
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'from' => BillInput::month(...),
            'to' => BillInput::month(...),
            'groupBy' => BillInput::grouping(...),
        ], ['from', 'to']);
        if ($given instanceof Problem) {
            return $given;
        }

        return $given['to'] < $given['from']
            ? new Problem('invalid_input', 'to must not be before from.')
            : new Input($given + ['groupBy' => 'MONTH']);
    }
}
