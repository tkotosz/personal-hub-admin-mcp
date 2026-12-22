<?php

declare(strict_types=1);

namespace App\Application\DraftStatement\Component;

use App\Application\Shared\Bills\BillRows;
use App\Application\Shared\Bills\ChangeStatement;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The draft saved: nothing is sent. */
final readonly class SaveDraft
{
    public function __construct(private ChangeStatement $statement)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = $this->statement->send('DraftStatement', 'createStatement', $input->data, 'DRAFT');

        return $statement instanceof Problem ? $statement : new Reply([
            'receipt' => 'Draft saved. Nothing was sent.',
            'statement' => BillRows::wholeStatement($statement),
        ]);
    }
}
