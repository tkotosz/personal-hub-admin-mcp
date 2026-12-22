<?php

declare(strict_types=1);

namespace App\Application\DeleteMemory\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\GuidanceRows;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;

/**
 * A core memory or a skill is not deleted here: that would take what the owner approved out of
 * force, which only the owner does. Guidance is in Claude's mind, so only that is looked at.
 */
final readonly class ProtectGuidance
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(BrainMemoryId $memory): BrainMemoryId|Problem
    {
        if (!str_starts_with($memory->asString(), 'claude/')) {
            return $memory;
        }
        $result = $this->gateway->execute('FindGuidance', []);
        if ($result instanceof Problem) {
            return $result;
        }
        $guidance = GuidanceRows::read($result->data['brainGuidance'] ?? null);
        if ($guidance === null) {
            return BrainPayload::unconfirmed(false);
        }

        return in_array($memory->asString(), array_column($guidance, 'memoryId'), true)
            ? new Problem('conflict', 'This is a core memory or a skill: only the owner removes it, in Admin at '
                . GuidanceRows::ADMIN_PATH . '. One saved by mistake: undo its save with undo_memory_change.')
            : $memory;
    }
}
