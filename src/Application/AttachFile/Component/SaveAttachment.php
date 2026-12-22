<?php

declare(strict_types=1);

namespace App\Application\AttachFile\Component;

use App\Application\AttachFile\Data\FileToAttach;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\Files\FileAnswer;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveAttachment
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(FileToAttach $toAttach): Reply|Problem
    {
        $target = $toAttach->attachment;
        $role = $target->role === null ? [] : ['role' => $target->role];
        $saved = match ($target->kind) {
            'ITEM' => $this->toItem(['itemId' => $target->targetId] + $toAttach->file + $role),
            'PURCHASE' => $this->toPurchase(['purchaseId' => $target->targetId] + $toAttach->file + $role),
            'MEMORY' => $this->toMemory(['memoryId' => $target->targetId] + $toAttach->file),
        };
        if ($saved instanceof Problem) {
            return $saved;
        }

        return new Reply([
            'attachedTo' => [
                'kind' => $target->kind,
                'id' => $target->targetId,
                'name' => is_string($saved['name']) ? $saved['name'] : null,
                'adminPath' => match ($target->kind) {
                    'ITEM' => '/inventory?item=' . rawurlencode($target->targetId),
                    'PURCHASE' => '/inventory?purchase=' . rawurlencode($target->targetId),
                    'MEMORY' => '/brain/memories/' . $target->targetId,
                },
            ],
            'file' => [
                'id' => $target->fileId,
                'name' => $toAttach->file['name'],
                'path' => $toAttach->file['path'],
                'adminPath' => FileAnswer::adminPath($target->fileId, (string) $toAttach->file['path']),
            ],
            'entryId' => is_string($saved['entryId'] ?? null) ? $saved['entryId'] : null,
            'actionId' => is_string($saved['actionId'] ?? null) ? $saved['actionId'] : null,
        ]);
    }

    /**
     * @param array<string, int|string> $input
     * @return array{name: mixed, entryId: mixed}|Problem
     */
    private function toItem(array $input): array|Problem
    {
        $saved = InventoryAnswer::entry(
            $this->gateway->execute('AttachItemFile', ['input' => $input]),
            'addItemFile',
        );

        return $saved instanceof Problem
            ? $saved
            : ['name' => $saved['item']['name'] ?? null, 'entryId' => $saved['entry']['id'] ?? null];
    }

    /**
     * @param array<string, int|string> $input
     * @return array{name: mixed}|Problem
     */
    private function toPurchase(array $input): array|Problem
    {
        $purchase = InventoryAnswer::changed(
            $this->gateway->execute('AttachPurchaseFile', ['input' => $input]),
            'addPurchaseFile',
            'purchase',
        );

        return $purchase instanceof Problem ? $purchase : ['name' => $purchase['shop'] ?? null];
    }

    /**
     * @param array<string, int|string> $input
     * @return array{name: mixed, actionId: mixed}|Problem
     */
    private function toMemory(array $input): array|Problem
    {
        $payload = BrainPayload::read(
            $this->gateway->execute('AttachMemoryFile', ['input' => $input]),
            'attachBrainFile',
            write: true,
        );
        if ($payload instanceof Problem) {
            return $payload;
        }
        $memory = $payload['memory'] ?? null;

        return is_array($memory)
            ? ['name' => $memory['title'] ?? null, 'actionId' => $payload['actionId'] ?? null]
            : BrainPayload::unconfirmed(true);
    }
}
