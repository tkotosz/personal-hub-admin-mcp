<?php

declare(strict_types=1);

namespace App\Application\AssignBill\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The bill sent to its place, as it is afterwards. */
final readonly class GivePlace
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $bill = BillAnswer::changed($this->gateway->execute('AssignBill', $input->data), 'assignBill', 'bill');

        return $bill instanceof Problem ? $bill : new Reply(['bill' => BillRows::whole($bill)]);
    }
}
