<?php

declare(strict_types=1);

namespace App\Tests\Application;

/** Kits as the inventory service answers them in the scenarios, and as the tools give them: all made up. */
final class KitReplies
{
    private const array SUMMER = [
        'variant' => 'Summer', 'things' => 2, 'carriedGrams' => 1650, 'wornGrams' => 0,
        'carriedNotWeighed' => 0, 'wornNotWeighed' => 0,
    ];
    private const array WINTER = [
        'variant' => 'Winter', 'things' => 3, 'carriedGrams' => 1650, 'wornGrams' => 420,
        'carriedNotWeighed' => 1, 'wornNotWeighed' => 0,
    ];
    private const array POLES = [
        'name' => 'Tent', 'brand' => 'Sample Outdoor', 'model' => 'Ridge 2',
        'weight' => ['grams' => 200, 'from' => 'MAKER'], 'quantity' => 1, 'bag' => 'Saddle bag', 'part' => 'Poles',
        'variant' => null, 'isWorn' => false, 'isPrivate' => false, 'isTaken' => true, 'note' => 'Under the straps.',
    ];
    private const array GLOVES = [
        'name' => 'Thick gloves', 'brand' => null, 'model' => null, 'weight' => null, 'quantity' => 2, 'bag' => null,
        'part' => null, 'variant' => 'Winter', 'isWorn' => true, 'isPrivate' => true, 'isTaken' => true,
        'note' => null,
    ];

    private function __construct()
    {
    }

    /** @return array<string, mixed> a kit in the service's list */
    public static function brief(string $name): array
    {
        return [
            'id' => 'kit-1', 'name' => $name, 'text' => 'Two nights out.', 'describes' => null,
            'variants' => ['Summer', 'Winter'], 'sums' => [self::SUMMER, self::WINTER],
        ];
    }

    /** @return array<string, mixed> a kit that says what a bike is built of */
    public static function bike(string $name): array
    {
        return [
            'describes' => ['id' => 'item-3', 'name' => 'Bike'], 'id' => 'kit/2', 'text' => null, 'variants' => [],
            'sums' => [['variant' => null] + self::SUMMER],
        ] + self::brief($name);
    }

    /** @return array<string, mixed> the first kit, whole */
    public static function whole(string $name): array
    {
        return self::brief($name) + [
            'version' => 5, 'createdAt' => '2026-03-02T10:00:00.000Z', 'updatedAt' => '2026-03-03T10:00:00.000Z',
            'facts' => [['name' => 'Nights', 'value' => '2']],
            'bags' => [
                ['name' => 'Saddle bag', 'liters' => 11.5, 'item' => ['id' => 'item-4'], 'sums' => [self::SUMMER]],
                ['name' => 'Pockets', 'liters' => null, 'item' => null, 'sums' => []],
            ],
            'groups' => [[
                'name' => 'Sleeping', 'sums' => [self::WINTER],
                'lines' => [['item' => ['id' => 'item-1']] + self::POLES, ['item' => null] + self::GLOVES],
            ]],
        ];
    }

    /** @return array<string, mixed> the first kit as a tool lists it */
    public static function listed(string $name): array
    {
        return self::brief($name) + ['adminPath' => '/inventory/kits/kit-1'];
    }

    /** @return array<string, mixed> the bike's kit as a tool lists it */
    public static function listedBike(string $name): array
    {
        return [
            'describes' => ['id' => 'item-3', 'name' => 'Bike', 'adminPath' => '/inventory?item=item-3'],
            'adminPath' => '/inventory/kits/kit%2F2',
        ] + self::bike($name);
    }

    /** @return array<string, mixed> the first kit as a tool shows it whole */
    public static function shown(string $name): array
    {
        return [
            'bags' => [
                ['name' => 'Saddle bag', 'liters' => 11.5, 'itemId' => 'item-4', 'sums' => [self::SUMMER]],
                ['name' => 'Pockets', 'liters' => null, 'itemId' => null, 'sums' => []],
            ],
            'groups' => [[
                'name' => 'Sleeping', 'sums' => [self::WINTER],
                'lines' => [['itemId' => 'item-1'] + self::POLES, ['itemId' => null] + self::GLOVES],
            ]],
        ] + self::listed($name) + self::whole($name);
    }

    /** @return array<string, mixed> the first kit as it is given to be saved */
    public static function given(string $name): array
    {
        return [
            'name' => $name, 'text' => 'Two nights out.', 'describesItemId' => 'item-3',
            'facts' => [['name' => 'Nights', 'value' => '2']], 'variants' => ['Summer', 'Winter'],
            'bags' => [['name' => 'Saddle bag', 'liters' => 11.5, 'itemId' => 'item-4'], ['name' => 'Pockets']],
            'groups' => [[
                'name' => 'Sleeping',
                'lines' => [
                    [
                        'itemId' => 'item-1', 'weight' => ['grams' => 200, 'from' => 'MAKER'], 'quantity' => 1,
                        'bag' => 'Saddle bag', 'part' => 'Poles', 'note' => 'Under the straps.',
                    ],
                    [
                        'name' => 'Thick gloves', 'brand' => 'Sample', 'model' => 'Warm', 'quantity' => 2,
                        'variant' => 'Winter', 'isWorn' => true, 'isPrivate' => true,
                    ],
                ],
            ]],
        ];
    }
}
