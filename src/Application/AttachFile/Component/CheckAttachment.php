<?php

declare(strict_types=1);

namespace App\Application\AttachFile\Component;

use App\Application\AttachFile\Data\Attachment;
use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckAttachment
{
    private const array TARGETS = ['itemId' => 'ITEM', 'purchaseId' => 'PURCHASE', 'memoryId' => 'MEMORY'];

    public function __invoke(Input $input): Attachment|Problem
    {
        $id = InventoryInput::text(FileInput::MAX_ID);
        $given = InventoryInput::given($input->data, [
            'fileId' => $id,
            'itemId' => $id,
            'purchaseId' => $id,
            'memoryId' => self::memory(...),
            'role' => InventoryInput::oneOf(FileInput::ROLES),
        ], ['fileId']);
        if ($given instanceof Problem) {
            return $given;
        }
        $targets = array_intersect_key($given, self::TARGETS);
        if (count($targets) !== 1) {
            return new Problem('invalid_input', 'Give exactly one of itemId, purchaseId and memoryId.');
        }
        $kind = self::TARGETS[array_key_first($targets)];
        if ($kind === 'MEMORY' && isset($given['role'])) {
            return new Problem('invalid_input', 'A file on a memory has no role: leave it out.');
        }
        /** @var array{fileId: string, role?: string} $given */
        /** @var non-empty-array<string, string> $targets */

        return new Attachment($given['fileId'], $kind, array_first($targets), $given['role'] ?? null);
    }

    private static function memory(mixed $value): string|Problem
    {
        $id = BrainMemoryId::fromAnyMind($value);

        return $id instanceof Problem ? $id : $id->asString();
    }
}
