<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Reply;

/** What the inventory service answers in the scenarios: made-up items, shops and prices. */
final class InventoryReplies
{
    /** What a scenario calls a change: the operation and the field it answers in. */
    public const array CHANGES = [
        'add the order' => ['AddPurchase', 'createPurchase'],
        'add the item' => ['AddItem', 'createItem'],
        'change the item' => ['UpdateItem', 'updateItem'],
        'mark the item gone' => ['MarkItemGone', 'markItemGone'],
        'add the note' => ['AddItemNote', 'addItemNote'],
        'add the page' => ['AddItemLink', 'addItemLink'],
        'take off the entry' => ['RemoveItemEntry', 'removeItemEntry'],
        'save the kit' => ['SaveKit', 'saveKit'],
        'add to the kit' => ['AddToKit', 'addToKit'],
    ];

    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $more
     * @return array<string, mixed> an item as the service gives it
     */
    public static function item(string $id, array $more = []): array
    {
        return $more + [
            'id' => $id, 'name' => 'Tent', 'brand' => 'Sample Outdoor', 'model' => 'Ridge 2', 'details' => 'green',
            'quantity' => 1, 'location' => 'attic', 'status' => 'IN_USE', 'goneOn' => null,
            'acquiredOn' => '2026-03-02', 'warrantyUntil' => '2028-03-02', 'returnBy' => null,
            'category' => ['name' => 'Camping'], 'price' => ['amount' => '199.90', 'currency' => 'EUR'],
            'purchase' => ['id' => 'order-1', 'shop' => 'Example Shop', 'orderedOn' => '2026-02-27'],
            'serialNumber' => 'SN-100', 'acquired' => 'BOUGHT', 'warrantyNote' => null, 'goneAmount' => null,
            'weight' => ['grams' => 1450, 'from' => 'SCALE'], 'about' => 'Stands in any wind.',
            'officialLink' => ['url' => 'https://outdoor.example/ridge-2'],
        ];
    }

    /** @return array<string, mixed> the same item as a list gives it */
    public static function itemRow(string $id): array
    {
        return [
            'id' => $id, 'name' => 'Tent', 'adminPath' => "/inventory?item=$id", 'brand' => 'Sample Outdoor',
            'model' => 'Ridge 2', 'details' => 'green', 'quantity' => 1, 'category' => 'Camping',
            'location' => 'attic', 'status' => 'IN_USE', 'goneOn' => null, 'acquiredOn' => '2026-03-02',
            'price' => ['amount' => '199.90', 'currency' => 'EUR'], 'warrantyUntil' => '2028-03-02',
            'returnBy' => null, 'weight' => ['grams' => 1450, 'from' => 'SCALE'],
            'purchase' => ['id' => 'order-1', 'shop' => 'Example Shop', 'orderedOn' => '2026-02-27'],
        ];
    }

    /** @return array<string, mixed> the same item with everything a change can change */
    public static function itemFacts(string $id): array
    {
        return self::itemRow($id) + [
            'serialNumber' => 'SN-100', 'acquired' => 'BOUGHT', 'warrantyNote' => null, 'goneAmount' => null,
            'about' => 'Stands in any wind.', 'officialLink' => 'https://outdoor.example/ridge-2',
        ];
    }

    /** @return array<string, mixed> the item in full, with its order, its papers and its entries */
    public static function wholeItem(string $id): array
    {
        return self::item($id, [
            'nextReminderAt' => '2028-02-02T08:00:00.000Z', 'createdAt' => '2026-03-02T10:00:00.000Z',
            'updatedAt' => '2026-03-03T10:00:00.000Z', 'deletedAt' => null,
            'purchase' => [
                'id' => 'order-1', 'shop' => 'Example Shop', 'seller' => 'Sample Partner', 'orderNumber' => 'A-1',
                'orderedOn' => '2026-02-27', 'orderLink' => 'https://shop.example/orders/A-1',
                'total' => ['amount' => '214.90', 'currency' => 'EUR'],
                'files' => [[
                    'fileId' => 'file 1', 'name' => 'invoice.pdf', 'role' => 'RECEIPT',
                    'mediaType' => 'application/pdf',
                ]],
                'items' => [
                    ['id' => $id, 'name' => 'Tent', 'status' => 'IN_USE'],
                    ['id' => 'item-2', 'name' => 'Pegs', 'status' => 'LOST'],
                ],
            ],
            'entries' => [
                self::note('entry-2', 'The zip was replaced under warranty.'),
                ['file' => [
                    'fileId' => 'file-2', 'name' => 'manual.pdf', 'role' => 'MANUAL',
                    'mediaType' => 'application/pdf',
                ], 'kind' => 'FILE', 'text' => null] + self::note('entry-1', ''),
            ],
            'kits' => [['id' => 'kit/1', 'name' => 'Weekend']],
        ]);
    }

    /** @return array<string, mixed> */
    public static function note(string $id, string $text): array
    {
        return [
            'id' => $id, 'kind' => 'NOTE', 'createdAt' => '2026-03-03T10:00:00.000Z', 'text' => $text,
            'url' => null, 'title' => null, 'file' => null,
        ];
    }

    /**
     * @param array<string, mixed> $records
     * @return Reply a change that was made, with the records it answers with
     */
    public static function done(string $change, array $records): Reply
    {
        return new Reply([self::CHANGES[$change][1] => $records + ['userErrors' => []]]);
    }
}
