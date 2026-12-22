<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Component;

use App\Application\CreateMemory\Data\NewMemory;
use App\Application\Shared\BrainPayload;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;

/** A bookmark is made only when no memory has its page yet; any other memory passes through. */
final readonly class KeepPageOnce
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(NewMemory $new): NewMemory|Problem
    {
        if ($new->input['kind'] !== 'BOOKMARK') {
            return $new;
        }
        $result = $this->gateway->execute('FindByAddress', ['address' => $new->additions->references[0]]);
        if ($result instanceof Problem) {
            return $result;
        }
        if (array_key_exists('brainMemoryAt', $result->data) && $result->data['brainMemoryAt'] === null) {
            return $new;
        }
        $memory = $result->data['brainMemoryAt'] ?? null;
        $id = BrainMemoryId::fromAnyMind(is_array($memory) ? $memory['id'] ?? null : null);
        if ($id instanceof Problem || !is_array($memory) || !is_string($memory['title'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }

        return new Problem('conflict', "Memory {$id->asString()} (\"{$memory['title']}\") has this page already. "
            . 'Nothing was made. ' . (($memory['deletedAt'] ?? null) === null
                ? 'Add what is new to it with change_memory.'
                : 'It was deleted: to bring it back, undo that action (list_memory_changes, undo_memory_change).'));
    }
}
