<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\BrainMemoryId;

/** The schemas the inventory tools share. */
final class InventorySchema
{
    /** @return array<string, mixed> an ID, a cursor, a name */
    public static function text(string $description = '', int $longest = InventoryInput::MAX_TEXT): array
    {
        return self::described(['type' => 'string', 'minLength' => 1, 'maxLength' => $longest], $description);
    }

    /** @return array<string, mixed> */
    public static function day(string $description = ''): array
    {
        return self::described(['type' => 'string', 'format' => 'date'], $description);
    }

    /** @return array<string, mixed> */
    public static function webAddress(string $description = 'An http or https address.'): array
    {
        return self::text($description, InventoryInput::MAX_ADDRESS);
    }

    /** @return array<string, mixed> */
    public static function between(int $least, int $most): array
    {
        return ['type' => 'integer', 'minimum' => $least, 'maximum' => $most];
    }

    /**
     * @param list<string> $values
     * @return array<string, mixed>
     */
    public static function oneOf(array $values): array
    {
        return ['type' => 'string', 'enum' => $values];
    }

    /** @return array<string, mixed> an amount given, in the owner's currency unless it names one */
    public static function money(string $description = ''): array
    {
        return self::described([
            'type' => 'object',
            'properties' => [
                'amount' => [
                    'type' => 'string',
                    'pattern' => InventoryInput::AMOUNT_PATTERN,
                    'description' => 'A decimal: "24990", "34.99".',
                ],
                'currency' => [
                    'type' => 'string',
                    'pattern' => InventoryInput::CURRENCY_PATTERN,
                    'description' => 'HUF when left out.',
                ],
            ],
            'required' => ['amount'],
            'additionalProperties' => false,
        ], $description);
    }

    /** @return array<string, array<string, mixed>> what a new item is described by */
    public static function itemFields(): array
    {
        return [
            'name' => self::text('What the owner calls it: Frame bag, Dishwasher.'),
            'brand' => self::text('', InventoryInput::MAX_SHORT_TEXT),
            'model' => self::text('', InventoryInput::MAX_SHORT_TEXT),
            'details' => self::text('One line: size, color, capacity.'),
            'serialNumber' => self::text('', InventoryInput::MAX_SHORT_TEXT),
            'quantity' => self::between(1, InventoryInput::MAX_QUANTITY)
                + ['description' => 'How many; the price is what all of them cost.'],
            'category' => self::text('Its name, from list_item_categories.', InventoryInput::MAX_CATEGORY),
            'location' => self::text('Where it is: home, garage.', InventoryInput::MAX_SHORT_TEXT),
            'acquired' => self::oneOf(InventoryInput::ACQUIRED),
            'acquiredOn' => [
                'type' => 'string',
                'pattern' => InventoryInput::PARTIAL_DATE_PATTERN,
                'description' => 'The day it arrived: YYYY-MM-DD, or only YYYY-MM or YYYY. A purchase\'s item '
                    . 'has the day of the order when left out.',
            ],
            'price' => self::money('What it cost, without shipping.'),
            'warrantyUntil' => self::day('Give this or warrantyMonths, not both.'),
            'warrantyMonths' => self::between(1, InventoryInput::MAX_WARRANTY_MONTHS)
                + ['description' => 'Counted from the day it arrived, which has to be a whole day.'],
            'warrantyNote' => self::text('', InventoryInput::MAX_WARRANTY_NOTE),
            'returnBy' => self::day('The last day it can be sent back.'),
            'weight' => self::weight('What one of it weighs.'),
            'about' => self::text(
                'What the owner thinks of it, in a sentence or two, for others to read. Their words: never made up.',
                InventoryInput::MAX_ABOUT,
            ),
        ];
    }

    /** @return array<string, array<string, mixed>> what an item outside of a new purchase has as well */
    public static function singleItemFields(): array
    {
        return [
            ...self::itemFields(),
            'officialLink' => self::webAddress('Its page at its maker, not at a shop.'),
            'purchaseId' => self::text('The order it came with, from get_item.'),
        ];
    }

    /** @return array<string, mixed> a weight given */
    public static function weight(string $description): array
    {
        return self::described([
            'type' => 'object',
            'properties' => [
                'grams' => self::between(1, InventoryInput::MAX_GRAMS),
                'from' => self::oneOf(InventoryInput::WEIGHED)
                    + ['description' => 'SCALE: the owner weighed it. MAKER: what its maker says.'],
            ],
            'required' => ['grams', 'from'],
            'additionalProperties' => false,
        ], $description);
    }

    /** @return array<string, array<string, mixed>> the same for a change: null clears a field, but not the name */
    public static function changedFields(): array
    {
        $fields = self::singleItemFields();

        return ['name' => $fields['name'], ...array_map(self::orNull(...), array_diff_key($fields, ['name' => 0]))];
    }

    /** @return array<string, mixed> which item or kit it is */
    public static function namedItem(): array
    {
        return self::record(self::nameFields());
    }

    /** @return array<string, mixed> an item in a list */
    public static function item(): array
    {
        return self::record(self::listedFields());
    }

    /** @return array<string, mixed> an item with everything a change can change */
    public static function itemFacts(): array
    {
        return self::record(self::factFields());
    }

    /** @return array<string, mixed> an item with its purchase, notes, links and files */
    public static function wholeItem(): array
    {
        $text = self::textOrNull();

        return self::record([
            ...self::factFields(),
            'nextReminderAt' => $text,
            'createdAt' => $text,
            'updatedAt' => $text,
            'deletedAt' => $text,
            'purchase' => self::orNull(self::record([
                ...self::purchaseFields(),
                'files' => self::listOf(self::file()),
                'otherItems' => self::listOf(self::record([...self::nameFields(), 'status' => $text])),
            ])),
            'entries' => self::listOf(self::entry()),
            'kits' => self::listOf(self::namedItem()),
        ]);
    }

    /** @return array<string, mixed> */
    public static function purchase(): array
    {
        return self::record(self::purchaseFields());
    }

    /** @return array<string, mixed> a note, a link or a file on an item */
    public static function entry(): array
    {
        $text = self::textOrNull();

        return self::record([
            'id' => $text,
            'kind' => $text,
            'createdAt' => $text,
            'text' => $text,
            'url' => $text,
            'title' => $text,
            'file' => self::orNull(self::file()),
        ]);
    }

    /** @return array<string, mixed> something ordered online, with its things, parcels and mails */
    public static function order(): array
    {
        $text = self::textOrNull();
        $flag = ['type' => ['boolean', 'null']];

        return self::record([
            'id' => $text,
            'shop' => $text,
            'orderNumber' => $text,
            'orderedOn' => $text,
            'dueOn' => $text,
            'arrivedOn' => $text,
            'status' => $text,
            'isLate' => $flag,
            'needsLook' => $flag,
            'isStray' => $flag,
            'closedAt' => $text,
            'total' => self::amount(),
            'products' => self::listOf(self::record([
                'name' => $text,
                'quantity' => self::numberOrNull(),
                'putAway' => $flag,
                'price' => self::amount(),
            ])),
            'parcels' => self::listOf(self::record([
                'number' => $text,
                'courier' => $text,
                'status' => $text,
                'expectedOn' => $text,
                'pickupPlace' => $text,
                'pickupCode' => $text,
                'pickupLastDay' => $text,
                'deliveredOn' => $text,
            ])),
            'mails' => self::listOf(self::record([
                'kind' => $text,
                'subject' => $text,
                'sender' => $text,
                'receivedAt' => $text,
            ])),
            'mayBelongTo' => self::listOf(self::record(['id' => $text, 'shop' => $text, 'orderNumber' => $text])),
            'purchaseId' => $text,
            'adminPath' => $text,
        ]);
    }

    /** @return array<string, mixed> the memory that points to an item, or why none is given */
    public static function brainMemory(): array
    {
        return self::record([
            'state' => self::oneOf(['FOUND', 'DELETED', 'NONE', 'NOT_KNOWN']),
            'memoryId' => ['type' => ['string', 'null'], 'pattern' => BrainMemoryId::ANY_PATTERN],
            'kind' => self::textOrNull(),
            'title' => self::textOrNull(),
            'adminPath' => self::textOrNull(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function textOrNull(): array
    {
        return ['type' => ['string', 'null']];
    }

    /** @return array<string, mixed> */
    public static function numberOrNull(): array
    {
        return ['type' => ['integer', 'null']];
    }

    /**
     * @param array<string, mixed> $items
     * @return array<string, mixed>
     */
    public static function listOf(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, mixed> an object that always has these fields
     */
    public static function record(array $fields): array
    {
        return ['type' => 'object', 'properties' => $fields, 'required' => array_keys($fields)];
    }

    /**
     * What is given back as it was read: what is not known is null there, so null is the same as left out.
     *
     * @param array<string, array<string, mixed>> $fields
     * @param list<string> $required
     * @return array<string, array<string, mixed>>
     */
    public static function orNone(array $fields, array $required = []): array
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
     * @return array<string, mixed> a record given, where null is the same as left out
     */
    public static function given(array $fields, array $required = []): array
    {
        return ['type' => 'object', 'properties' => self::orNone($fields, $required)]
            + ($required === [] ? [] : ['required' => $required])
            + ['additionalProperties' => false];
    }

    /** @return array<string, array<string, mixed>> */
    private static function nameFields(): array
    {
        return ['id' => self::textOrNull(), 'name' => self::textOrNull(), 'adminPath' => self::textOrNull()];
    }

    /** @return array<string, array<string, mixed>> */
    private static function listedFields(): array
    {
        $text = self::textOrNull();

        return [
            ...self::nameFields(),
            'brand' => $text,
            'model' => $text,
            'details' => $text,
            'quantity' => self::numberOrNull(),
            'category' => $text,
            'location' => $text,
            'status' => $text,
            'goneOn' => $text,
            'acquiredOn' => $text,
            'price' => self::amount(),
            'warrantyUntil' => $text,
            'returnBy' => $text,
            'weight' => self::weighed(),
            'purchase' => self::orNull(self::record(['id' => $text, 'shop' => $text, 'orderedOn' => $text])),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function factFields(): array
    {
        $text = self::textOrNull();

        return [
            ...self::listedFields(),
            'serialNumber' => $text,
            'acquired' => $text,
            'warrantyNote' => $text,
            'goneAmount' => self::amount(),
            'about' => $text,
            'officialLink' => $text,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function purchaseFields(): array
    {
        $text = self::textOrNull();

        return [
            'id' => $text,
            'shop' => $text,
            'seller' => $text,
            'orderNumber' => $text,
            'orderedOn' => $text,
            'orderLink' => $text,
            'total' => self::amount(),
            'adminPath' => $text,
        ];
    }

    /** @return array<string, mixed> */
    private static function file(): array
    {
        $text = self::textOrNull();

        return self::record([
            'fileId' => $text,
            'name' => $text,
            'role' => $text,
            'mediaType' => $text,
            'documentPath' => $text,
        ]);
    }

    /** @return array<string, mixed> an amount as the service gives it, or none */
    private static function amount(): array
    {
        return self::orNull(self::record(['amount' => self::textOrNull(), 'currency' => self::textOrNull()]));
    }

    /** @return array<string, mixed> a weight as the service gives it, or none */
    public static function weighed(): array
    {
        return self::orNull(self::record(['grams' => self::numberOrNull(), 'from' => self::textOrNull()]));
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    public static function orNull(array $schema): array
    {
        return ['anyOf' => [$schema, ['type' => 'null']]];
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    private static function described(array $schema, string $description): array
    {
        return $description === '' ? $schema : $schema + ['description' => $description];
    }
}
