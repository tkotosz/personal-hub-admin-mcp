<?php

declare(strict_types=1);

namespace App\Application\GetBillingMonth\Component;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The month the statements are for. */
final readonly class CheckMonth
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = BillInput::given($input->data, ['month' => BillInput::month(...)], ['month']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
