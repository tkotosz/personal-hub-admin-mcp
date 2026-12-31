<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Inventory\KitInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class KitInputTest extends TestCase
{
    /** @return iterable<string, array{string, mixed}> a field of a kit, and a value it takes */
    public static function kitTakes(): iterable
    {
        $long = str_repeat('á', 100);
        yield 'the longest name' => ['name', $long];
        yield 'the longest text' => ['text', str_repeat('á', 2000)];
        yield 'the item it describes' => ['describesItemId', 'item-1'];
        yield 'no fact' => ['facts', []];
        yield 'the most facts' => ['facts', array_fill(0, 30, ['name' => $long, 'value' => $long])];
        yield 'the most variants' => ['variants', array_fill(0, 6, $long)];
        yield 'the most bags' => ['bags', array_fill(0, 30, ['name' => $long, 'liters' => 500.0])];
        yield 'the most groups' => ['groups', array_fill(0, 30, ['name' => $long])];
        yield 'the most lines' => ['groups', [['name' => 'All', 'lines' => array_fill(0, 300, ['name' => 'Peg'])]]];
    }

    #[DataProvider('kitTakes')]
    public function testAValidFieldOfAKitIsGivenAsItIs(string $field, mixed $value): void
    {
        self::assertSame([$field => $value], InventoryInput::given([$field => $value], KitInput::kitFields()));
    }

    /** @return iterable<string, array{string, mixed, string}> a field, a value it refuses, and what is said */
    public static function kitRefuses(): iterable
    {
        $long = str_repeat('á', 101);
        yield 'a name too long' => ['name', $long, 'name must be 1 to 100 characters, not only spaces.'];
        yield 'a text too long' => ['text', str_repeat('á', 2001), 'text must be 1 to 2000'];
        yield 'an empty item' => ['describesItemId', '', 'describesItemId must be 1 to 200'];
        yield 'too many facts' => [
            'facts', array_fill(0, 31, ['name' => 'a', 'value' => 'b']), 'facts must be a list of 0 to 30.',
        ];
        yield 'a fact without a name' => ['facts', [['value' => 'b']], 'facts 1: name is required.'];
        yield 'a fact in words' => ['facts', ['Gears'], 'facts 1: name is required.'];
        yield 'a value too long' => ['facts', [['name' => 'a', 'value' => $long]], 'facts 1: value must be 1 to 100'];
        yield 'too many variants' => ['variants', array_fill(0, 7, 'a'), 'variants must be a list of 0 to 6.'];
        yield 'a variant too long' => ['variants', ['a', $long], 'variants 2 must be 1 to 100'];
        yield 'too many bags' => ['bags', array_fill(0, 31, ['name' => 'a']), 'bags must be a list of 0 to 30.'];
        yield 'a bag without a name' => ['bags', [['liters' => 5]], 'bags 1: name is required.'];
        yield 'a bag of nothing' => ['bags', [['name' => 'a', 'liters' => 0]], 'bags 1: liters must be'];
        yield 'a bag too big' => ['bags', [['name' => 'a', 'liters' => 500.5]], 'above 0, at most 500.'];
        yield 'a bag of no item' => ['bags', [['name' => 'a', 'itemId' => '']], 'bags 1: itemId must be'];
        yield 'too many groups' => ['groups', array_fill(0, 31, ['name' => 'a']), 'groups must be a list of 0 to 30.'];
        yield 'a group without a name' => ['groups', [['lines' => []]], 'groups 1: name is required.'];
        yield 'too many lines' => [
            'groups', [['name' => 'a', 'lines' => array_fill(0, 301, ['name' => 'b'])]],
            'groups 1: lines must be a list of 0 to 300.',
        ];
        yield 'a line that is wrong' => [
            'groups', [['name' => 'a'], ['name' => 'b', 'lines' => [['name' => 'c', 'quantity' => 0]]]],
            'groups 2: lines 1: quantity must be',
        ];
    }

    #[DataProvider('kitRefuses')]
    public function testAnInvalidFieldOfAKitIsRefusedWithItsPlace(string $field, mixed $value, string $message): void
    {
        self::assertProblem($message, InventoryInput::given([$field => $value], KitInput::kitFields()));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function lineTakes(): iterable
    {
        $long = str_repeat('á', 100);
        yield 'an item' => [['itemId' => 'item-1']];
        yield 'the most of an item' => [['itemId' => 'item-1', 'quantity' => 1000, 'part' => $long]];
        yield 'words with everything' => [[
            'name' => $long, 'brand' => $long, 'model' => $long, 'weight' => ['grams' => 5, 'from' => 'SCALE'],
            'quantity' => 1, 'bag' => $long, 'variant' => $long, 'isWorn' => true, 'isPrivate' => false,
            'note' => str_repeat('á', 500),
        ]];
    }

    /** @param array<string, mixed> $line */
    #[DataProvider('lineTakes')]
    public function testAValidLineIsGivenAsItIs(array $line): void
    {
        self::assertSame($line, KitInput::line($line, 'The thing'));
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function lineRefuses(): iterable
    {
        $long = str_repeat('á', 101);
        yield 'nothing' => [[], 'The thing needs an itemId, or a name for what is not in the inventory.'];
        yield 'words alone' => ['Peg', 'The thing needs an itemId, or a name'];
        yield 'an empty item' => [['itemId' => ''], 'The thing: itemId must be'];
        yield 'a name too long' => [['name' => $long], 'The thing: name must be 1 to 100'];
        yield 'a brand too long' => [['name' => 'a', 'brand' => $long], 'brand must be 1 to 100'];
        yield 'a model too long' => [['name' => 'a', 'model' => $long], 'model must be 1 to 100'];
        yield 'a weight of nobody' => [['name' => 'a', 'weight' => ['grams' => 5]], 'The thing: weight: from is'];
        yield 'too many' => [['name' => 'a', 'quantity' => 1001], 'must be a whole number between 1 and 1000.'];
        yield 'a bag too long' => [['name' => 'a', 'bag' => $long], 'bag must be 1 to 100'];
        yield 'a part too long' => [['name' => 'a', 'part' => $long], 'part must be 1 to 100'];
        yield 'a variant too long' => [['name' => 'a', 'variant' => $long], 'variant must be 1 to 100'];
        yield 'worn in words' => [['name' => 'a', 'isWorn' => 'yes'], 'isWorn must be true or false.'];
        yield 'private in words' => [['name' => 'a', 'isPrivate' => 'yes'], 'isPrivate must be true or false.'];
        yield 'a note too long' => [['name' => 'a', 'note' => str_repeat('á', 501)], 'note must be 1 to 500'];
    }

    #[DataProvider('lineRefuses')]
    public function testAnInvalidLineIsRefusedByName(mixed $line, string $message): void
    {
        self::assertProblem($message, KitInput::line($line, 'The thing'));
    }

    private static function assertProblem(string $message, mixed $result): void
    {
        self::assertInstanceOf(Problem::class, $result);
        self::assertSame('invalid_input', $result->kind);
        self::assertStringContainsString($message, $result->message);
    }
}
