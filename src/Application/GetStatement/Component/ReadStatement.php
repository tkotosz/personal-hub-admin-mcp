<?php

declare(strict_types=1);

namespace App\Application\GetStatement\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The statement, its bills and what each charges. */
final readonly class ReadStatement
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = BillAnswer::one($this->gateway->execute('GetStatement', $input->data), 'statement');

        return $statement instanceof Problem
            ? $statement
            : new Reply(['statement' => BillRows::wholeStatement($statement)]);
    }
}
