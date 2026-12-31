<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

/** Kits as the tools give them: the service's own sums, never added up here. */
final readonly class KitRows
{
    private const array SUM = [
        'variant', 'things', 'carriedGrams', 'wornGrams', 'carriedNotWeighed', 'wornNotWeighed',
    ];

    /**
     * Which kit it is.
     *
     * @param array<mixed> $kit
     * @return array<string, mixed>
     */
    public static function named(array $kit): array
    {
        return [
            ...InventoryRows::fields($kit, ['id', 'name']),
            'adminPath' => InventoryRows::path('/inventory/kits/', $kit['id'] ?? null),
        ];
    }

    /**
     * A kit in the list.
     *
     * @param array<mixed> $kit
     * @return array<string, mixed>
     */
    public static function brief(array $kit): array
    {
        $describes = $kit['describes'] ?? null;
        $variants = $kit['variants'] ?? null;

        return [
            ...self::named($kit),
            ...InventoryRows::fields($kit, ['text']),
            'describes' => is_array($describes) ? InventoryRows::named($describes) : null,
            'variants' => is_array($variants) ? array_values(array_filter($variants, is_string(...))) : [],
            'sums' => self::sums($kit),
        ];
    }

    /**
     * A kit whole, with the fields save_kit takes under their own names.
     *
     * @param array<mixed> $kit
     * @return array<string, mixed>
     */
    public static function whole(array $kit): array
    {
        return [
            ...self::brief($kit),
            ...InventoryRows::fields($kit, ['version', 'createdAt', 'updatedAt']),
            'facts' => array_map(
                static fn(array $fact): array => InventoryRows::fields($fact, ['name', 'value']),
                InventoryAnswer::rows($kit['facts'] ?? null) ?? [],
            ),
            'bags' => array_map(static fn(array $bag): array => [
                ...InventoryRows::fields($bag, ['name', 'liters']),
                'itemId' => self::itemId($bag),
                'sums' => self::sums($bag),
            ], InventoryAnswer::rows($kit['bags'] ?? null) ?? []),
            'groups' => array_map(static fn(array $group): array => [
                ...InventoryRows::fields($group, ['name']),
                'sums' => self::sums($group),
                'lines' => array_map(self::line(...), InventoryAnswer::rows($group['lines'] ?? null) ?? []),
            ], InventoryAnswer::rows($kit['groups'] ?? null) ?? []),
        ];
    }

    /**
     * @param array<mixed> $line
     * @return array<string, mixed>
     */
    private static function line(array $line): array
    {
        return [
            'itemId' => self::itemId($line),
            ...InventoryRows::fields($line, ['name', 'brand', 'model']),
            'weight' => InventoryRows::weight($line['weight'] ?? null),
            ...InventoryRows::fields($line, [
                'quantity', 'bag', 'part', 'variant', 'isWorn', 'isPrivate', 'isTaken', 'note',
            ]),
        ];
    }

    /**
     * @param array<mixed> $of a kit, a group or a bag
     * @return list<array<string, mixed>>
     */
    private static function sums(array $of): array
    {
        return array_map(
            static fn(array $sum): array => InventoryRows::fields($sum, self::SUM),
            InventoryAnswer::rows($of['sums'] ?? null) ?? [],
        );
    }

    /** @param array<mixed> $of a line or a bag */
    private static function itemId(array $of): mixed
    {
        return is_array($of['item'] ?? null) ? $of['item']['id'] ?? null : null;
    }
}
