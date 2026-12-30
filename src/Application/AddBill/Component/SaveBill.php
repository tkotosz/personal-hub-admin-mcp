<?php

declare(strict_types=1);

namespace App\Application\AddBill\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The bill saved, as the bills service has it. It has no ID to read it by when that is not confirmed. */
final readonly class SaveBill
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $bill = BillAnswer::changed($this->gateway->execute('AddBill', $input->data), 'addManualBill', 'bill');
        if ($bill instanceof Problem) {
            return $bill->kind === 'uncertain'
                ? new Problem(
                    'uncertain',
                    'The bill may already be saved. Look for it with list_bills before retrying.',
                )
                : $bill;
        }

        return new Reply(['bill' => BillRows::whole($bill)]);
    }
}
