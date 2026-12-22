<?php

declare(strict_types=1);

namespace App\Application\ShareStatement\Component;

use App\Application\Shared\Bills\BillAnswer;
use App\Application\Shared\Bills\BillRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** A new link to the documents, replacing an earlier one. */
final readonly class MakeLink
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = BillAnswer::changed(
            $this->gateway->execute('ShareStatement', $input->data),
            'shareStatement',
            'statement',
        );
        if ($statement instanceof Problem) {
            return $statement;
        }
        $row = BillRows::statement($statement);

        return is_array($row['share']) && is_string($row['share']['url'] ?? null)
            ? new Reply([
                'receipt' => 'Link made. Anyone with it can download the documents until it expires. It was sent to '
                    . 'nobody.',
                'statement' => $row,
            ])
            : BillAnswer::uncertain();
    }
}
