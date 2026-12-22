<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddPurchase\AddPurchase as AddPurchaseUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\Tool;

final class AddPurchase implements Tool
{
    public function name(): string
    {
        return 'add_purchase';
    }

    public function description(): string
    {
        return 'Add what the owner bought: one order with its items, as its confirmation lists them. Look with '
            . 'find_items first (status ANY), so that it is not there already: a repeat makes a second one. '
            . 'Leave out what is no item to keep: what is used up (food, glue, batteries), digital things, '
            . 'subscriptions. total is what was paid in all, shipping included; an item\'s price is its line on '
            . 'the order. A category name that is not there yet makes a new category: take one from '
            . 'list_item_categories. After an uncertain result look with find_items before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'shop' => InventorySchema::text(),
                'seller' => InventorySchema::text('Who sold it, when not the shop itself: a claim goes to them.'),
                'orderNumber' => InventorySchema::text('', InventoryInput::MAX_SHORT_TEXT),
                'orderedOn' => InventorySchema::day(),
                'total' => InventorySchema::money(),
                'orderLink' => InventorySchema::webAddress('The order in the shop\'s account.'),
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => InventorySchema::itemFields(),
                        'required' => ['name'],
                        'additionalProperties' => false,
                    ],
                    'minItems' => 1,
                    'maxItems' => InventoryInput::MAX_ITEMS,
                ],
            ],
            'required' => ['shop', 'orderedOn', 'items'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'purchase' => InventorySchema::purchase(),
            'items' => InventorySchema::listOf(InventorySchema::item()),
        ]);
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'AddPurchase';
    }

    public function useCase(): string
    {
        return AddPurchaseUseCase::class;
    }
}
