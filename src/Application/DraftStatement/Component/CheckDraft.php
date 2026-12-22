<?php

declare(strict_types=1);

namespace App\Application\DraftStatement\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The property, the month and what the draft holds. */
final readonly class CheckDraft
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'propertyId' => BillInput::text(...),
            'month' => BillInput::month(...),
            'bills' => BillInput::statementBills(...),
            'lines' => BillInput::lines(...),
            'message' => BillInput::message(...),
        ], ['propertyId', 'month', 'bills']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
