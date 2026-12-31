<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InventoryInputTest extends TestCase
{
    /** @return iterable<string, array{string, mixed}> a field of an item, and a value it takes */
    public static function accepted(): iterable
    {
        yield 'the longest name' => ['name', str_repeat('á', 200)];
        yield 'the longest brand' => ['brand', str_repeat('á', 100)];
        yield 'the longest model' => ['model', str_repeat('á', 100)];
        yield 'the longest details' => ['details', str_repeat('á', 200)];
        yield 'the longest serial number' => ['serialNumber', str_repeat('1', 100)];
        yield 'one' => ['quantity', 1];
        yield 'very many' => ['quantity', 100000];
        yield 'the longest category' => ['category', str_repeat('á', 60)];
        yield 'the longest location' => ['location', str_repeat('á', 100)];
        yield 'a gift' => ['acquired', 'GIFT'];
        yield 'a year' => ['acquiredOn', '2019'];
        yield 'a month' => ['acquiredOn', '2019-12'];
        yield 'a day' => ['acquiredOn', '2028-02-29'];
        yield 'a whole amount' => ['price', ['amount' => '24990']];
        yield 'an amount with its currency' => ['price', ['amount' => '34.99', 'currency' => 'EUR']];
        yield 'the largest amount' => ['price', ['amount' => str_repeat('9', 13) . '.9']];
        yield 'the end of the warranty' => ['warrantyUntil', '2028-02-29'];
        yield 'a month of warranty' => ['warrantyMonths', 1];
        yield 'a century of warranty' => ['warrantyMonths', 1200];
        yield 'the longest warranty note' => ['warrantyNote', str_repeat('á', 300)];
        yield 'the last day to return' => ['returnBy', '2026-03-16'];
        yield 'a gram' => ['weight', ['grams' => 1, 'from' => 'SCALE']];
        yield 'a ton' => ['weight', ['grams' => 1_000_000, 'from' => 'MAKER']];
        yield 'the longest opinion' => ['about', str_repeat('á', 500)];
    }

    #[DataProvider('accepted')]
    public function testAValidFieldIsGivenAsItIs(string $field, mixed $value): void
    {
        self::assertSame([$field => $value], InventoryInput::changes([$field => $value], InventoryInput::itemFields()));
    }

    /** @return iterable<string, array{string, mixed, string}> a field, a value it refuses, and what is said */
    public static function refused(): iterable
    {
        yield 'only spaces' => ['name', ' ', 'name must be 1 to 200 characters, not only spaces.'];
        yield 'a name too long' => ['name', str_repeat('á', 201), 'name must be 1 to 200'];
        yield 'a number for a text' => ['name', 5, 'name must be'];
        yield 'a brand too long' => ['brand', str_repeat('á', 101), 'brand must be 1 to 100'];
        yield 'a model too long' => ['model', str_repeat('á', 101), 'model must be 1 to 100'];
        yield 'details too long' => ['details', str_repeat('á', 201), 'details must be 1 to 200'];
        yield 'a serial number too long' => ['serialNumber', str_repeat('1', 101), 'serialNumber must be 1 to 100'];
        yield 'none' => ['quantity', 0, 'quantity must be a whole number between 1 and 100000.'];
        yield 'too many' => ['quantity', 100001, 'quantity must be'];
        yield 'half' => ['quantity', 1.5, 'quantity must be'];
        yield 'a category too long' => ['category', str_repeat('á', 61), 'category must be 1 to 60'];
        yield 'a location too long' => ['location', str_repeat('á', 101), 'location must be 1 to 100'];
        yield 'found' => ['acquired', 'FOUND', 'acquired must be one of BOUGHT, GIFT, OTHER.'];
        yield 'month 13' => ['acquiredOn', '2019-13', 'acquiredOn must be a valid YYYY-MM-DD, or only YYYY-MM'];
        yield 'no such day' => ['acquiredOn', '2019-02-29', 'acquiredOn must be'];
        yield 'a year and more' => ['acquiredOn', "2019\n", 'acquiredOn must be'];
        yield 'a year as a number' => ['acquiredOn', 2019, 'acquiredOn must be'];
        yield 'a price alone' => ['price', '24990', 'needs an amount as a decimal text, such as "24990" or "34.99"'];
        yield 'an amount as a number' => ['price', ['amount' => 24990], 'price needs an amount'];
        yield 'an amount below zero' => ['price', ['amount' => '-1'], 'not below zero.'];
        yield 'three decimals' => ['price', ['amount' => '1.999'], 'price needs an amount'];
        yield 'an amount and more' => ['price', ['amount' => "1\n"], 'price needs an amount'];
        yield 'a small currency' => ['price', ['amount' => '1', 'currency' => 'eur'], 'The currency of price must be'];
        yield 'a currency and more' => ['price', ['amount' => '1', 'currency' => "EUR\n"], 'The currency of price'];
        yield 'a currency as a number' => ['price', ['amount' => '1', 'currency' => 1], 'The currency of price'];
        yield 'a warranty until no day' => ['warrantyUntil', '2027-02-29', 'warrantyUntil must be a valid day'];
        yield 'no month of warranty' => ['warrantyMonths', 0, 'warrantyMonths must be'];
        yield 'over a century' => ['warrantyMonths', 1201, 'between 1 and 1200'];
        yield 'a warranty note too long' => ['warrantyNote', str_repeat('á', 301), 'warrantyNote must be 1 to 300'];
        yield 'a return by no day' => ['returnBy', 'soon', 'returnBy must be a valid day'];
        yield 'a number for a weight' => ['weight', 5, 'weight: grams is required.'];
        yield 'a weight without a source' => ['weight', ['grams' => 5], 'weight: from is required.'];
        yield 'no gram' => ['weight', ['grams' => 0, 'from' => 'SCALE'], 'weight: grams must be a whole number'];
        yield 'over a ton' => ['weight', ['grams' => 1_000_001, 'from' => 'SCALE'], 'between 1 and 1000000.'];
        yield 'a guess' => ['weight', ['grams' => 5, 'from' => 'GUESS'], 'from must be one of SCALE, MAKER.'];
        yield 'an opinion too long' => ['about', str_repeat('á', 501), 'about must be 1 to 500'];
    }

    #[DataProvider('refused')]
    public function testAnInvalidFieldIsRefusedByName(string $field, mixed $value, string $message): void
    {
        self::assertProblem($message, InventoryInput::changes([$field => $value], InventoryInput::itemFields()));
    }

    public function testNothingIsLeftOutOfWhatIsGivenButClearedOnlyInAChange(): void
    {
        $checks = InventoryInput::itemFields();
        $data = ['unknown' => 1, 'location' => 'attic', 'price' => null, 'name' => 'Tent'];

        self::assertSame(['name' => 'Tent', 'location' => 'attic'], InventoryInput::given($data, $checks, ['name']));
        self::assertSame(
            ['name' => 'Tent', 'location' => 'attic', 'price' => null],
            InventoryInput::changes($data, $checks),
        );
        self::assertProblem('price is required.', InventoryInput::given($data, $checks, ['name', 'price']));
        self::assertProblem('brand is required.', InventoryInput::given($data, $checks, ['brand']));
    }

    public function testAnItemOutsideOfANewPurchaseHasAnOfficialPageAndAnOrderAsWell(): void
    {
        $data = ['name' => 'Tent', 'officialLink' => 'https://outdoor.example/ridge-2', 'purchaseId' => 'order-1'];

        self::assertSame($data, InventoryInput::changes($data, InventoryInput::singleItemFields()));
        self::assertSame(['name' => 'Tent'], InventoryInput::changes($data, InventoryInput::itemFields()));
        self::assertProblem(
            'officialLink must be an http or https address.',
            InventoryInput::changes(['officialLink' => 'outdoor.example'], InventoryInput::singleItemFields()),
        );
    }

    public function testAWebAddressIsOneThatABrowserOpens(): void
    {
        $longest = 'https://shop.example/' . str_repeat('a', 1979);

        self::assertSame($longest, InventoryInput::webAddress($longest, 'url'));
        foreach ([$longest . 'a', 'ftp://shop.example', 'shop.example', 5] as $address) {
            self::assertProblem('url must be an http or https address.', InventoryInput::webAddress($address, 'url'));
        }
    }

    public function testTheItemsOfAPurchaseAreCheckedOneByOne(): void
    {
        $most = array_fill(0, 100, ['name' => 'Peg']);

        self::assertSame($most, InventoryInput::items($most, 'items'));
        self::assertSame([['name' => 'Peg']], InventoryInput::items([['name' => 'Peg', 'brand' => null]], 'items'));
        foreach ([[...$most, ['name' => 'Peg']], [], ['name' => 'Peg'], 'Peg'] as $list) {
            self::assertProblem('items must be a list of 1 to 100 items.', InventoryInput::items($list, 'items'));
        }
        self::assertProblem('Item 2: name is required.', InventoryInput::items([['name' => 'Peg'], 'Peg'], 'items'));
    }

    private static function assertProblem(string $message, mixed $result): void
    {
        self::assertInstanceOf(Problem::class, $result);
        self::assertSame('invalid_input', $result->kind);
        self::assertStringContainsString($message, $result->message);
    }
}
