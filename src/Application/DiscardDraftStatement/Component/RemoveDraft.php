<?php

declare(strict_types=1);

namespace App\Application\DiscardDraftStatement\Component;

use App\Application\Shared\Bills\BillRows;
use App\Application\Shared\Bills\ChangeStatement;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The draft removed, as it was before. */
final readonly class RemoveDraft
{
    public function __construct(private ChangeStatement $statement)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $statement = $this->statement->send('DiscardDraftStatement', 'deleteStatement', $input->data, 'DRAFT');

        return $statement instanceof Problem ? $statement : new Reply([
            'receipt' => 'This draft was removed. Its bills are free again.',
            'statement' => BillRows::statement($statement),
        ]);
    }
}
