<?php

declare(strict_types=1);

namespace App\Application\ListMemoryChanges\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadChanges
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $made = BrainPayload::query($this->gateway->execute('ListMemoryChanges', $input->data), 'brainActions');
        if ($made instanceof Problem) {
            return $made;
        }
        $page = MemoryRows::page($made, 'changes', static fn(array $row): array => [
            'actionId' => $row['id'] ?? null,
            'what' => $row['reason'] ?? null,
            'madeBy' => $row['madeBy'] ?? null,
            'context' => $row['context'] ?? null,
            'at' => $row['at'] ?? null,
            'undoes' => $row['undoes'] ?? null,
            'undoneBy' => $row['undoneBy'] ?? null,
            'changedRows' => $row['changedRows'] ?? null,
        ]);

        return $page === null ? BrainPayload::unconfirmed(false) : new Reply($page);
    }
}
