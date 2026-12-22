<?php

declare(strict_types=1);

namespace App\Application\CorrectBill\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The corrected fields saved, and the bill as it is afterwards. */
final readonly class SaveFields
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $bill = BillAnswer::changed($this->gateway->execute('CorrectBill', $input->data), 'correctBill', 'bill');

        return $bill instanceof Problem ? $bill : new Reply(['bill' => BillRows::whole($bill)]);
    }
}
