<?php

declare(strict_types=1);

namespace App\Application\GetBill\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The bill, with what was found on it. */
final readonly class ReadBill
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $bill = BillAnswer::one($this->gateway->execute('GetBill', $input->data), 'bill');

        return $bill instanceof Problem ? $bill : new Reply(['bill' => BillRows::whole($bill)]);
    }
}
