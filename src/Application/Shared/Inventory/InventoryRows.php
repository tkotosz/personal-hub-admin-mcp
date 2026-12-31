<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

/**
 * Items and purchases as the tools give them: the fields a tool names, amounts as the service keeps
 * them, and where the owner sees each in the admin app.
 */
final readonly class InventoryRows
{
    /**
     * Which item it is.
     *
     * @param array<mixed> $item
     * @return array<string, mixed>
     */
    public static function named(array $item): array
    {
        return [
            ...self::fields($item, ['id', 'name']),
            'adminPath' => self::path('/inventory?item=', $item['id'] ?? null),
        ];
    }

    /**
     * An item in a list.
     *
     * @param array<mixed> $item
     * @return array<string, mixed>
     */
    public static function item(array $item): array
    {
        $category = is_array($item['category'] ?? null) ? $item['category'] : [];
        $purchase = $item['purchase'] ?? null;

        return [
            ...self::named($item),
            ...self::fields($item, ['brand', 'model', 'details', 'quantity']),
            'category' => self::fields($category, ['name'])['name'],
            ...self::fields($item, ['location', 'status', 'goneOn', 'acquiredOn']),
            'price' => self::money($item['price'] ?? null),
            ...self::fields($item, ['warrantyUntil', 'returnBy']),
            'weight' => self::weight($item['weight'] ?? null),
            'purchase' => is_array($purchase) ? self::fields($purchase, ['id', 'shop', 'orderedOn']) : null,
        ];
    }

    /**
     * Everything the owner says about an item: what a change can change.
     *
     * @param array<mixed> $item
     * @return array<string, mixed>
     */
    public static function itemFacts(array $item): array
    {
        return [
            ...self::item($item),
            ...self::fields($item, ['serialNumber', 'acquired', 'warrantyNote']),
            'goneAmount' => self::money($item['goneAmount'] ?? null),
            ...self::fields($item, ['about']),
            'officialLink' => is_array($item['officialLink'] ?? null) ? $item['officialLink']['url'] ?? null : null,
        ];
    }

    /**
     * An item in full: with its purchase, that purchase's papers and other items, its own notes, links
     * and files, and the kits it is in.
     *
     * @param array<mixed> $item
     * @return array<string, mixed>
     */
    public static function wholeItem(array $item): array
    {
        $purchase = is_array($item['purchase'] ?? null) ? $item['purchase'] : null;
        $others = array_filter(
            InventoryAnswer::rows($purchase['items'] ?? null) ?? [],
            static fn(array $other): bool => ($other['id'] ?? null) !== ($item['id'] ?? null),
        );

        return [
            ...self::itemFacts($item),
            ...self::fields($item, ['nextReminderAt', 'createdAt', 'updatedAt', 'deletedAt']),
            'purchase' => $purchase === null ? null : [
                ...self::purchase($purchase),
                'files' => array_map(self::file(...), InventoryAnswer::rows($purchase['files'] ?? null) ?? []),
                'otherItems' => array_map(static fn(array $other): array => [
                    ...self::named($other),
                    ...self::fields($other, ['status']),
                ], array_values($others)),
            ],
            'entries' => array_map(self::entry(...), InventoryAnswer::rows($item['entries'] ?? null) ?? []),
            'kits' => array_map(KitRows::named(...), InventoryAnswer::rows($item['kits'] ?? null) ?? []),
        ];
    }

    /**
     * @param array<mixed> $purchase
     * @return array<string, mixed>
     */
    public static function purchase(array $purchase): array
    {
        return [
            ...self::fields($purchase, ['id', 'shop', 'seller', 'orderNumber', 'orderedOn', 'orderLink']),
            'total' => self::money($purchase['total'] ?? null),
            'adminPath' => self::path('/inventory?purchase=', $purchase['id'] ?? null),
        ];
    }

    /**
     * A note, a link or a file on an item.
     *
     * @param array<mixed> $entry
     * @return array<string, mixed>
     */
    public static function entry(array $entry): array
    {
        return [
            ...self::fields($entry, ['id', 'kind', 'createdAt', 'text', 'url', 'title']),
            'file' => is_array($entry['file'] ?? null) ? self::file($entry['file']) : null,
        ];
    }

    /**
     * The named fields of a record, null where it has none.
     *
     * @param array<mixed> $record
     * @param list<string> $names
     * @return array<string, bool|float|int|string|null>
     */
    public static function fields(array $record, array $names): array
    {
        $fields = [];
        foreach ($names as $name) {
            $value = $record[$name] ?? null;
            $fields[$name] = is_scalar($value) ? $value : null;
        }

        return $fields;
    }

    /**
     * @param array<mixed> $file
     * @return array<string, mixed>
     */
    private static function file(array $file): array
    {
        return [
            ...self::fields($file, ['fileId', 'name', 'role', 'mediaType']),
            'documentPath' => self::path('/ids/', $file['fileId'] ?? null),
        ];
    }

    /** @return array<string, bool|float|int|string|null>|null an amount and its currency, never added up */
    public static function money(mixed $money): ?array
    {
        return is_array($money) ? self::fields($money, ['amount', 'currency']) : null;
    }

    /** @return array<string, bool|float|int|string|null>|null grams, and who says so */
    public static function weight(mixed $weight): ?array
    {
        return is_array($weight) ? self::fields($weight, ['grams', 'from']) : null;
    }

    public static function path(string $start, mixed $id): ?string
    {
        return is_string($id) ? $start . rawurlencode($id) : null;
    }
}
