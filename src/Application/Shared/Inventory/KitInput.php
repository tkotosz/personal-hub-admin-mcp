<?php

declare(strict_types=1);

namespace App\Application\Shared\Inventory;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Food\FoodInput;
use App\Domain\Problem;

/** What the kit tools are given, checked before anything is sent to the inventory service. */
final readonly class KitInput
{
    public const int MAX_NAME = 100;
    public const int MAX_TEXT = 2000;
    public const int MAX_NOTE = 500;
    public const int MAX_FACTS = 30;
    public const int MAX_VARIANTS = 6;
    public const int MAX_BAGS = 30;
    public const int MAX_LITERS = 500;
    public const int MAX_GROUPS = 30;
    public const int MAX_LINES = 300;
    public const int MAX_QUANTITY = 1000;
    /** The largest whole number the API takes. */
    public const int MAX_VERSION = 2_147_483_647;

    /** @return array<string, callable(mixed, string): mixed> a kit whole */
    public static function kitFields(): array
    {
        return [
            'name' => self::name(),
            'text' => InventoryInput::text(self::MAX_TEXT),
            'describesItemId' => self::id(),
            'facts' => FoodInput::listOf(
                self::record(['name' => self::name(), 'value' => self::name()], ['name', 'value']),
                0,
                self::MAX_FACTS,
            ),
            'variants' => FoodInput::listOf(self::name(), 0, self::MAX_VARIANTS),
            'bags' => FoodInput::listOf(self::record([
                'name' => self::name(),
                'liters' => FoodInput::number(self::MAX_LITERS, orNone: false),
                'itemId' => self::id(),
            ], ['name']), 0, self::MAX_BAGS),
            'groups' => FoodInput::listOf(self::record([
                'name' => self::name(),
                'lines' => FoodInput::listOf(self::line(...), 0, self::MAX_LINES),
            ], ['name']), 0, self::MAX_GROUPS),
        ];
    }

    /** @return array<string, callable(mixed, string): mixed> one thing in a kit */
    public static function lineFields(): array
    {
        return [
            'itemId' => self::id(),
            'name' => self::name(),
            'brand' => self::name(),
            'model' => self::name(),
            'weight' => InventoryInput::weight(...),
            'quantity' => InventoryInput::between(1, self::MAX_QUANTITY),
            'bag' => self::name(),
            'part' => self::name(),
            'variant' => self::name(),
            'isWorn' => BillInput::flag(...),
            'isPrivate' => BillInput::flag(...),
            'note' => InventoryInput::text(self::MAX_NOTE),
        ];
    }

    /**
     * An item by its ID, or a thing in words by its name.
     *
     * @return array<string, mixed>|Problem
     */
    public static function line(mixed $value, string $name): array|Problem
    {
        $line = self::record(self::lineFields(), [])($value, $name);

        return $line instanceof Problem || isset($line['itemId']) || isset($line['name'])
            ? $line
            : new Problem('invalid_input', "$name needs an itemId, or a name for what is not in the inventory.");
    }

    /** @return callable(mixed, string): (string|Problem) */
    public static function id(): callable
    {
        return InventoryInput::text(InventoryInput::MAX_TEXT);
    }

    /** @return callable(mixed, string): (string|Problem) */
    public static function name(): callable
    {
        return InventoryInput::text(self::MAX_NAME);
    }

    /**
     * A record in a list: what is wrong in it is named with its place.
     *
     * @param array<string, callable(mixed, string): mixed> $checks
     * @param list<string> $required
     * @return callable(mixed, string): (array<string, mixed>|Problem)
     */
    private static function record(array $checks, array $required): callable
    {
        return static function (mixed $value, string $name) use ($checks, $required): array|Problem {
            $record = InventoryInput::given(is_array($value) ? $value : [], $checks, $required);

            return $record instanceof Problem ? new Problem($record->kind, "$name: {$record->message}") : $record;
        };
    }
}
