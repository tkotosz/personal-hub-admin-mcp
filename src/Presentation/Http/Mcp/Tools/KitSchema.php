<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Inventory\KitInput;

/** The schemas the kit tools share. */
final class KitSchema
{
    /** @return array<string, array<string, mixed>> a kit given whole */
    public static function kitGiven(): array
    {
        return self::orNone([
            'name' => self::name('What the owner calls it: Bikepacking, Hiking.'),
            'text' => InventorySchema::text('What it is for, in the owner\'s words.', KitInput::MAX_TEXT),
            'describesItemId' => InventorySchema::text(
                'The item this kit describes (a bike with its parts): the kit weighs what that item does.',
            ),
            'facts' => self::listUpTo(KitInput::MAX_FACTS, self::given([
                'name' => self::name('Frame.'),
                'value' => self::name('Steel.'),
            ], ['name', 'value'])),
            'variants' => self::listUpTo(KitInput::MAX_VARIANTS, self::name())
                + ['description' => 'What it changes with: Summer, Winter. A line can be for one of them only.'],
            'bags' => self::listUpTo(KitInput::MAX_BAGS, self::given([
                'name' => self::name('Front basket.'),
                'liters' => ['type' => 'number', 'exclusiveMinimum' => 0, 'maximum' => KitInput::MAX_LITERS],
                'itemId' => InventorySchema::text(
                    'The item it is, when it is one. Its own weight counts only when it is a line too, such as in '
                        . 'a group Bags.',
                ),
            ], ['name'])),
            'groups' => self::listUpTo(KitInput::MAX_GROUPS, self::given([
                'name' => self::name('Sleeping, Kitchen, Tools.'),
                'lines' => self::listUpTo(KitInput::MAX_LINES, self::given(self::lineGiven())),
            ], ['name'])) + ['description' => 'At most ' . KitInput::MAX_LINES . ' lines in all.'],
        ], ['name']);
    }

    /** @return array<string, array<string, mixed>> one thing in a kit */
    public static function lineGiven(): array
    {
        return self::orNone([
            'itemId' => InventorySchema::text(
                'From find_items. Its name, brand, model and weight are the item\'s: leave them out (a part of it has '
                    . 'a weight of its own).',
            ),
            'name' => self::name('Instead of an itemId: a thing that is not in the inventory.'),
            'brand' => self::name(),
            'model' => self::name(),
            'weight' => InventorySchema::weight(
                'What one of it weighs: only for a thing in words, or for a part of an item.',
            ),
            'quantity' => InventorySchema::between(1, KitInput::MAX_QUANTITY) + ['default' => 1],
            'bag' => self::name('One of the kit\'s bags, by its name.'),
            'part' => self::name('Which part of the item, when it is packed apart: Poles.'),
            'variant' => self::name('The one it is for, by its name; always taken when left out.'),
            'isWorn' => ['type' => 'boolean', 'default' => false, 'description' => 'Worn, or fixed to the bike.'],
            'isPrivate' => [
                'type' => 'boolean',
                'default' => false,
                'description' => 'Only for the owner, never on a page others see.',
            ],
            'note' => InventorySchema::text('', KitInput::MAX_NOTE),
        ]);
    }

    /** @return array<string, mixed> a kit in the list */
    public static function brief(): array
    {
        return InventorySchema::record(self::briefFields());
    }

    /** @return array<string, mixed> a kit with all that is in it */
    public static function whole(): array
    {
        $text = InventorySchema::textOrNull();
        $flag = ['type' => ['boolean', 'null']];

        return InventorySchema::record([
            ...self::briefFields(),
            'version' => InventorySchema::numberOrNull(),
            'createdAt' => $text,
            'updatedAt' => $text,
            'facts' => InventorySchema::listOf(InventorySchema::record(['name' => $text, 'value' => $text])),
            'bags' => InventorySchema::listOf(InventorySchema::record([
                'name' => $text,
                'liters' => ['type' => ['number', 'null']],
                'itemId' => $text,
                'sums' => self::sums(),
            ])),
            'groups' => InventorySchema::listOf(InventorySchema::record([
                'name' => $text,
                'sums' => self::sums(),
                'lines' => InventorySchema::listOf(InventorySchema::record([
                    'itemId' => $text,
                    'name' => $text,
                    'brand' => $text,
                    'model' => $text,
                    'weight' => InventorySchema::weighed(),
                    'quantity' => InventorySchema::numberOrNull(),
                    'bag' => $text,
                    'part' => $text,
                    'variant' => $text,
                    'isWorn' => $flag,
                    'isPrivate' => $flag,
                    'isTaken' => $flag,
                    'note' => $text,
                ])),
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    public static function name(string $description = ''): array
    {
        return InventorySchema::text($description, KitInput::MAX_NAME);
    }

    /** @return array<string, array<string, mixed>> */
    private static function briefFields(): array
    {
        $text = InventorySchema::textOrNull();

        return [
            'id' => $text,
            'name' => $text,
            'adminPath' => $text,
            'text' => $text,
            'describes' => InventorySchema::orNull(InventorySchema::namedItem()),
            'variants' => InventorySchema::listOf(['type' => 'string']),
            'sums' => self::sums(),
        ];
    }

    /** @return array<string, mixed> what is taken weighs, for each variant */
    private static function sums(): array
    {
        $number = InventorySchema::numberOrNull();

        return InventorySchema::listOf(InventorySchema::record([
            'variant' => InventorySchema::textOrNull(),
            'things' => $number,
            'carriedGrams' => $number,
            'wornGrams' => $number,
            'carriedNotWeighed' => $number,
            'wornNotWeighed' => $number,
        ]));
    }

    /**
     * @param array<string, mixed> $items
     * @return array<string, mixed>
     */
    private static function listUpTo(int $most, array $items): array
    {
        return InventorySchema::listOf($items) + ['maxItems' => $most];
    }

    /**
     * A kit is given back as it was read, and there what is not known is null: null is the same as left out.
     *
     * @param array<string, array<string, mixed>> $fields
     * @param list<string> $required
     * @return array<string, array<string, mixed>>
     */
    private static function orNone(array $fields, array $required = []): array
    {
        foreach ($fields as $name => $field) {
            if (!in_array($name, $required, true) && is_string($field['type'])) {
                $fields[$name]['type'] = [$field['type'], 'null'];
            }
        }

        return $fields;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param list<string> $required
     * @return array<string, mixed>
     */
    private static function given(array $fields, array $required = []): array
    {
        return ['type' => 'object', 'properties' => self::orNone($fields, $required)]
            + ($required === [] ? [] : ['required' => $required])
            + ['additionalProperties' => false];
    }
}
