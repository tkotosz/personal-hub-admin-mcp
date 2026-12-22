<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Bills\BillInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillInputTest extends TestCase
{
    /** @return iterable<string, array{mixed, mixed}> what a check gives, and what it was given */
    public static function accepted(): iterable
    {
        yield 'the longest text' => [BillInput::text(str_repeat('á', 200), 'x'), str_repeat('á', 200)];
        yield 'a leap day' => [BillInput::day('2028-02-29', 'x'), '2028-02-29'];
        yield 'the last month of a year' => [BillInput::month('2026-12', 'x'), '2026-12'];
        yield 'the largest amount' => [BillInput::amount(2147483647, 'x'), 2147483647];
        yield 'the largest credit' => [BillInput::amount(-2147483647, 'x'), -2147483647];
        yield 'a currency' => [BillInput::currency('EUR', 'x'), 'EUR'];
        yield 'no' => [BillInput::flag(false, 'x'), false];
        yield 'the smallest page' => [BillInput::pageSize(1, 'x'), 1];
        yield 'the largest page' => [BillInput::pageSize(50, 'x'), 50];
        yield 'the longest message' => [BillInput::message(str_repeat('é', 5000), 'x'), str_repeat('é', 5000)];
        yield 'an empty message' => [BillInput::message('', 'x'), ''];
        yield 'no lines' => [BillInput::lines([], 'x'), []];
        $lines = array_fill(0, 100, ['label' => 'Repair', 'amount' => -1]);
        yield 'the most lines' => [BillInput::lines($lines, 'x'), $lines];
        $bills = array_fill(0, 100, ['billId' => 'b', 'charge' => 'TOTAL']);
        yield 'the most bills' => [BillInput::statementBills($bills, 'x'), $bills];
        yield 'a bill charges its amount to pay when nothing is said' => [
            BillInput::statementBills([['billId' => 'b']], 'x'),
            [['billId' => 'b', 'charge' => 'AMOUNT_TO_PAY']],
        ];
    }

    #[DataProvider('accepted')]
    public function testAValidValueIsGivenAsItIs(mixed $checked, mixed $expected): void
    {
        self::assertSame($expected, $checked);
    }

    /** @return iterable<string, array{mixed, string}> what a check gives, and what it says */
    public static function refused(): iterable
    {
        yield 'only spaces' => [BillInput::text(' ', 'billId'), 'billId must be 1 to 200 characters'];
        yield 'a text too long' => [BillInput::text(str_repeat('á', 201), 'billId'), 'billId must be'];
        yield 'a number for a text' => [BillInput::text(5, 'billId'), 'billId must be'];
        yield 'no such day' => [BillInput::day('2026-02-29', 'dueOn'), 'dueOn must be a valid day'];
        yield 'month 0' => [BillInput::month('2026-00', 'month'), 'month must be a valid month'];
        yield 'a month and more' => [BillInput::month("2026-12\n", 'month'), 'month must be a valid month'];
        yield 'an amount too large' => [BillInput::amount(2147483648, 'total'), 'total must be a whole number'];
        yield 'a credit too large' => [BillInput::amount(-2147483648, 'total'), 'total must be a whole number'];
        yield 'an amount as text' => [BillInput::amount('5', 'total'), 'total must be a whole number'];
        yield 'a currency of 4 letters' => [BillInput::currency('HUFF', 'currency'), 'currency must be a currency'];
        yield 'a small currency' => [BillInput::currency('huf', 'currency'), 'currency must be a currency'];
        yield 'yes as a number' => [BillInput::flag(1, 'personal'), 'personal must be true or false'];
        yield 'an unknown status' => [BillInput::status('OPEN', 'status'), 'one of DRAFT, SENT, PAID, VOID'];
        yield 'an empty page' => [BillInput::pageSize(0, 'first'), 'first must be between 1 and 50'];
        yield 'a page too large' => [BillInput::pageSize(51, 'first'), 'first must be between 1 and 50'];
        yield 'a message too long' => [BillInput::message(str_repeat('é', 5001), 'message'), 'at most 5000'];
        yield 'too many lines' => [
            BillInput::lines(array_fill(0, 101, ['label' => 'Repair', 'amount' => 1]), 'lines'),
            'lines must be a list of at most 100',
        ];
        yield 'a line that is no record' => [BillInput::lines(['Repair'], 'lines'), 'The label of each of lines'];
        yield 'a line without its amount' => [
            BillInput::lines([['label' => 'Repair']], 'lines'),
            'The amount of each of lines',
        ];
        yield 'too many bills' => [
            BillInput::statementBills(array_fill(0, 101, ['billId' => 'b']), 'bills'),
            'bills must be a list of 1 to 100',
        ];
        yield 'a bill that is no record' => [
            BillInput::statementBills(['bill-1'], 'bills'),
            'The billId of each of bills',
        ];
        yield 'an unknown charge' => [
            BillInput::statementBills([['billId' => 'b', 'charge' => 'HALF']], 'bills'),
            'The charge of each of bills must be one of AMOUNT_TO_PAY, TOTAL',
        ];
    }

    #[DataProvider('refused')]
    public function testAnInvalidValueIsRefusedByName(mixed $checked, string $message): void
    {
        self::assertInstanceOf(Problem::class, $checked);
        self::assertSame('invalid_input', $checked->kind);
        self::assertStringContainsString($message, $checked->message);
    }

    public function testOnlyTheKnownFieldsGivenAreKept(): void
    {
        $checks = ['a' => BillInput::text(...), 'b' => BillInput::flag(...), 'c' => BillInput::amount(...)];

        self::assertSame(
            ['a' => 'x', 'b' => false],
            BillInput::given(['b' => false, 'a' => 'x', 'c' => null, 'unknown' => 1], $checks, ['a']),
        );
        self::assertEquals(
            new Problem('invalid_input', 'c is required.'),
            BillInput::given(['a' => 'x', 'c' => null], $checks, ['a', 'c']),
        );
        self::assertInstanceOf(Problem::class, BillInput::given(['a' => 'x', 'b' => 'no'], $checks));
    }
}
