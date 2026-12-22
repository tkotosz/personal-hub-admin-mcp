<?php

declare(strict_types=1);

namespace App\Application\ListMemories\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadList
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $listed = BrainPayload::query($this->gateway->execute('ListMemories', $input->data), 'brainMemories');
        if ($listed instanceof Problem) {
            return $listed;
        }
        $page = MemoryRows::page($listed, 'memories', static fn(array $row): array => MemoryRows::memory($row)
            + ['properties' => MemoryRows::object($row['properties'] ?? null)]);

        return $page === null ? BrainPayload::unconfirmed(false) : new Reply($page);
    }
}
