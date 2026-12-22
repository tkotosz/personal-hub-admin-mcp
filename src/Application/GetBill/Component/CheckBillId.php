<?php

declare(strict_types=1);

namespace App\Application\GetBill\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The bill to read. */
final readonly class CheckBillId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, ['billId' => BillInput::text(...)], ['billId']);

        return $given instanceof Problem ? $given : new Input(['id' => $given['billId']]);
    }
}
