<?php

declare(strict_types=1);

namespace App\Application\ChangeRecurringAmount\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The new amount saved; bills already made are left as they are. */
final readonly class SaveAmount
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $recurring = BillAnswer::changed(
            $this->gateway->execute('ChangeRecurringAmount', $input->data),
            'changeRecurringAmount',
            'recurringBill',
        );

        return $recurring instanceof Problem ? $recurring : new Reply([
            'receipt' => 'Amount changed. Bills already made keep their amount: correct one with correct_bill if it '
                . 'should change.',
            'recurringBill' => BillRows::recurring($recurring),
        ]);
    }
}
