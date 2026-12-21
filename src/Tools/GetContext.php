<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\Tool;
use App\ToolError;

final class GetContext implements Tool
{
    public function name(): string { return 'get_context'; }

    public function description(): string
    {
        return 'Read a summary of one known owner Brain memory and its recorded place, when available. Use search to resolve an ambiguous name before requesting context.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN]],
            'required' => ['memoryId'],
            'additionalProperties' => false,
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                'kind' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'happenedFrom' => ['type' => ['string', 'null']],
                'happenedTo' => ['type' => ['string', 'null']],
                'happenedIn' => [
                    'type' => ['object', 'null'],
                    'properties' => [
                        'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                        'kind' => ['type' => 'string'],
                    ],
                    'required' => ['memoryId', 'kind'],
                ],
            ],
            'required' => ['memoryId', 'kind', 'title', 'happenedFrom', 'happenedTo', 'happenedIn'],
        ];
    }

    public function readOnly(): bool { return true; }
    public function operation(): string { return 'GetContext'; }

    public function run(Gateway $gateway, array $arguments): array
    {
        $id = BrainMemoryId::requireOwner($arguments['memoryId'] ?? null);
        $data = $gateway->execute($this->operation(), ['id' => $id]);
        if (array_key_exists('brainMemory', $data) && $data['brainMemory'] === null) {
            throw new ToolError('not_found', 'The owner memory could not be found. Verify the memory ID in Brain.');
        }

        $memory = $data['brainMemory'] ?? null;
        if (!is_array($memory) || ($memory['id'] ?? null) !== $id || ($memory['mind'] ?? null) !== 'OWNER'
            || !is_string($memory['kind'] ?? null) || !is_string($memory['title'] ?? null)
            || !array_key_exists('deletedAt', $memory)) {
            throw new ToolError('unavailable', 'Brain did not return a verifiable owner memory.');
        }
        if ($memory['deletedAt'] !== null) {
            throw new ToolError('not_found', 'The owner memory is deleted. Verify the memory in Brain.');
        }

        $place = $memory['happenedIn'] ?? null;
        $safePlace = is_array($place) && BrainMemoryId::isOwner($place['id'] ?? null)
            && ($place['kind'] ?? null) === 'PLACE' && ($place['deleted'] ?? null) === false
            ? ['memoryId' => $place['id'], 'kind' => $place['kind']]
            : null;

        return [
            'memoryId' => $id,
            'kind' => $memory['kind'],
            'title' => $memory['title'],
            'happenedFrom' => $memory['happenedFrom'] ?? null,
            'happenedTo' => $memory['happenedTo'] ?? null,
            'happenedIn' => $safePlace,
        ];
    }
}
