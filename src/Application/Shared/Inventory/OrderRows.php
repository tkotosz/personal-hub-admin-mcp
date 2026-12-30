<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

/** An order as the tool gives it: its things, its parcels and the mails that told of it. */
final readonly class OrderRows
{
    private const array ORDER = [
        'id', 'shop', 'orderNumber', 'orderedOn', 'dueOn', 'arrivedOn', 'status', 'isLate', 'needsLook', 'isStray',
        'closedAt',
    ];
    private const array PARCEL = [
        'number', 'courier', 'status', 'expectedOn', 'pickupPlace', 'pickupCode', 'pickupLastDay', 'deliveredOn',
    ];

    /**
     * @param array<mixed> $order
     * @return array<string, mixed>
     */
    public static function order(array $order): array
    {
        $purchase = is_array($order['purchase'] ?? null) ? $order['purchase'] : [];

        return [
            ...InventoryRows::fields($order, self::ORDER),
            'total' => InventoryRows::money($order['total'] ?? null),
            'products' => array_map(static fn(array $product): array => [
                ...InventoryRows::fields($product, ['name', 'quantity', 'putAway']),
                'price' => InventoryRows::money($product['price'] ?? null),
            ], self::rows($order, 'products')),
            'parcels' => self::listed($order, 'parcels', self::PARCEL),
            'mails' => self::listed($order, 'mails', ['kind', 'subject', 'sender', 'receivedAt']),
            'mayBelongTo' => self::listed($order, 'mayBelongTo', ['id', 'shop', 'orderNumber']),
            'purchaseId' => InventoryRows::fields($purchase, ['id'])['id'],
            'adminPath' => is_string($order['id'] ?? null) ? '/orders/' . rawurlencode($order['id']) : null,
        ];
    }

    /**
     * @param array<mixed> $order
     * @param list<string> $fields
     * @return list<array<string, mixed>>
     */
    private static function listed(array $order, string $name, array $fields): array
    {
        return array_map(
            static fn(array $row): array => InventoryRows::fields($row, $fields),
            self::rows($order, $name),
        );
    }

    /**
     * @param array<mixed> $order
     * @return list<array<mixed>>
     */
    private static function rows(array $order, string $name): array
    {
        return InventoryAnswer::rows($order[$name] ?? null) ?? [];
    }
}
