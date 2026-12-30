<?php

declare(strict_types=1);

namespace App\Application\AddBill\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** What the bill is for, its usage period and its amount, and exactly one place for it. */
final readonly class CheckNewBill
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, [
            'propertyId' => BillInput::text(...),
            'personal' => BillInput::flag(...),
            'type' => BillInput::type(...),
            'label' => BillInput::text(...),
            'periodFrom' => BillInput::day(...),
            'periodTo' => BillInput::day(...),
            'amount' => BillInput::amount(...),
            'currency' => BillInput::currency(...),
            'fileId' => BillInput::text(...),
        ], ['type', 'label', 'periodFrom', 'periodTo', 'amount']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (isset($given['propertyId']) === (($given['personal'] ?? false) === true)) {
            return new Problem('invalid_input', 'Give exactly one of propertyId or personal: true.');
        }
        if (isset($given['fileId'])) {
            $given['documentFileId'] = $given['fileId'];
            unset($given['fileId']);
        }

        return new Input(['input' => $given]);
    }
}
