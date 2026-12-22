<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetHubStatus\GetHubStatus as GetHubStatusUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class GetHubStatus implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'get_hub_status';
    }

    public function description(): string
    {
        return 'How the hub itself is, for "is something wrong?" and when something did not arrive: the '
            . 'services that are not well and why, the connections to outside services (a failing one, '
            . 'or one not granted, the owner fixes in Admin at /connections), every outside source '
            . 'with its last success, and the latest automation runs that went wrong in the last 30 '
            . 'days. A part that did not answer is null and named in notKnown: that is not the same as '
            . 'fine.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'services' => [
                'type' => ['object', 'null'],
                'properties' => [
                    'checkedAt' => InventorySchema::textOrNull(),
                    'running' => ['type' => 'integer'],
                    'notWell' => InventorySchema::listOf(InventorySchema::record([
                        'service' => InventorySchema::textOrNull(),
                        'health' => InventorySchema::textOrNull(),
                        'since' => InventorySchema::textOrNull(),
                        'problems' => InventorySchema::listOf(['type' => 'object']),
                    ])),
                ],
            ],
            'connections' => [
                'type' => ['object', 'null'],
                'properties' => [
                    'connections' => InventorySchema::listOf(InventorySchema::record([
                        'provider' => InventorySchema::textOrNull(),
                        'name' => InventorySchema::textOrNull(),
                        'status' => InventorySchema::textOrNull(),
                        'expiresAt' => InventorySchema::textOrNull(),
                        'lastError' => InventorySchema::textOrNull(),
                        'grants' => InventorySchema::listOf(['type' => 'object']),
                    ])),
                    'notGranted' => InventorySchema::listOf(['type' => 'object']),
                    'problems' => InventorySchema::listOf(['type' => 'string']),
                ],
            ],
            'sources' => [
                'type' => ['array', 'null'],
                'items' => InventorySchema::record([
                    'name' => InventorySchema::textOrNull(),
                    'kind' => InventorySchema::textOrNull(),
                    'enabled' => ['type' => 'boolean'],
                    'givesExports' => ['type' => 'boolean'],
                    'newestItemAt' => InventorySchema::textOrNull(),
                    'lastSuccessAt' => InventorySchema::textOrNull(),
                    'failingSince' => InventorySchema::textOrNull(),
                    'problem' => InventorySchema::textOrNull(),
                    'whatToDo' => InventorySchema::textOrNull(),
                ]),
            ],
            'failedRuns' => ['type' => ['array', 'null'], 'items' => RuleSchema::run()],
            'notKnown' => InventorySchema::listOf(['type' => 'string']),
        ]);
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'GetHubStatus';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['HubConnections', 'HubSources', 'HubFailedRuns'];
    }

    public function useCase(): string
    {
        return GetHubStatusUseCase::class;
    }
}
