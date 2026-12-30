<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Bills\BillAnswer;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillAnswerTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> the code, the kind, the next step */
    public static function refusals(): iterable
    {
        yield 'gone' => ['NOT_FOUND', 'not_found', 'Find its current ID'];
        yield 'another total' => ['TOTAL_CHANGED', 'conflict', 'show the owner the new total'];
        yield 'the month taken' => ['MONTH_TAKEN', 'conflict', 'a draft can be revised'];
        yield 'no draft' => ['NOT_DRAFT', 'conflict', 'tell the owner its status'];
        yield 'not sent' => ['NOT_SENT', 'conflict', 'tell the owner its status'];
        yield 'void' => ['VOID', 'conflict', 'tell the owner its status'];
        yield 'in a statement' => ['BILL_IN_STATEMENT', 'conflict', 'get_bill'];
        yield 'in a sent statement' => ['BILL_IN_SENT_STATEMENT', 'conflict', 'get_bill'];
        yield 'the document taken' => ['DOCUMENT_TAKEN', 'conflict', 'try again'];
        yield 'nothing to share' => ['NOTHING_TO_SHARE', 'conflict', 'no link is needed'];
        yield 'not read' => ['BILL_NOT_PARSED', 'invalid_input', 'correct_bill first'];
        yield 'no amount' => ['NO_AMOUNT', 'invalid_input', 'correct_bill first'];
        yield 'a photo to be read in' => ['DOCUMENT_IN_IMPORT', 'invalid_input', 'bills/photos/ with move_file'];
        yield 'any other' => ['INVALID_PERIOD', 'invalid_input', 'Correct the request and try again.'];
    }

    #[DataProvider('refusals')]
    public function testARefusalKeepsTheReasonAndSaysWhatToDo(string $code, string $kind, string $next): void
    {
        $problem = BillAnswer::changed(self::payload([
            'bill' => null,
            'userErrors' => [['code' => $code, 'message' => 'Because.']],
        ]), 'assignBill', 'bill');

        self::assertInstanceOf(Problem::class, $problem);
        self::assertSame($kind, $problem->kind);
        self::assertStringStartsWith("Nothing was changed ($code): Because. ", $problem->message);
        self::assertStringContainsString($next, $problem->message);
    }

    public function testALongReasonIsCutAndAMissingOneSaidSo(): void
    {
        $long = BillAnswer::changed(self::payload([
            'userErrors' => [['code' => 'NO_AMOUNT', 'message' => str_repeat('é', 301)]],
        ]), 'assignBill', 'bill');
        self::assertInstanceOf(Problem::class, $long);
        self::assertStringContainsString(' ' . str_repeat('é', 300) . '. ', $long->message);

        $silent = self::payload(['userErrors' => [['code' => 'NO_AMOUNT']]]);
        $missing = BillAnswer::changed($silent, 'assignBill', 'bill');
        self::assertInstanceOf(Problem::class, $missing);
        self::assertStringContainsString('No reason given.', $missing->message);
    }

    /** @return iterable<string, array{Reply|Problem}> */
    public static function unconfirmed(): iterable
    {
        yield 'no answer' => [new Problem('uncertain', 'Check the target.')];
        yield 'no payload' => [new Reply(['other' => []])];
        yield 'no word on errors' => [self::payload(['bill' => ['id' => 'b']])];
        yield 'an error without a code' => [self::payload(['userErrors' => [['message' => 'Because.']]])];
        yield 'an error that is none' => [self::payload(['userErrors' => ['x' => 'y']])];
        yield 'no record' => [self::payload(['bill' => null, 'userErrors' => []])];
    }

    #[DataProvider('unconfirmed')]
    public function testAChangeThatIsNotConfirmedIsUncertain(Reply|Problem $result): void
    {
        self::assertEquals(BillAnswer::uncertain(), BillAnswer::changed($result, 'assignBill', 'bill'));
    }

    public function testAnotherProblemOfTheGatewayIsKept(): void
    {
        $problem = new Problem('unavailable', 'Operation is not enabled.');

        self::assertSame($problem, BillAnswer::changed($problem, 'assignBill', 'bill'));
        self::assertSame($problem, BillAnswer::one($problem, 'bill'));
        self::assertSame($problem, BillAnswer::page($problem, 'bills'));
    }

    public function testOneRecordIsThereOrNotOrUnavailable(): void
    {
        self::assertSame(['id' => 'b'], BillAnswer::one(new Reply(['bill' => ['id' => 'b']]), 'bill'));
        $missing = BillAnswer::one(new Reply(['bill' => null]), 'bill');
        self::assertInstanceOf(Problem::class, $missing);
        self::assertSame('not_found', $missing->kind);
        self::assertStringStartsWith('No such bill. Find its current ID', $missing->message);
        self::assertEquals(BillAnswer::unavailable(), BillAnswer::one(new Reply(['other' => null]), 'bill'));
        self::assertEquals(BillAnswer::unavailable(), BillAnswer::one(new Reply(['bill' => 'b']), 'bill'));
    }

    public function testAPageHasACursorOnlyWhenThereIsMore(): void
    {
        $page = static fn(bool $more): Reply => new Reply(['bills' => [
            'nodes' => [['id' => 'b']],
            'pageInfo' => ['hasNextPage' => $more, 'endCursor' => 'c'],
            'totalCount' => 3,
        ]]);

        self::assertSame(
            ['nodes' => [['id' => 'b']], 'totalCount' => 3, 'more' => true, 'nextCursor' => 'c'],
            BillAnswer::page($page(true), 'bills'),
        );
        self::assertSame(
            ['nodes' => [['id' => 'b']], 'totalCount' => 3, 'more' => false, 'nextCursor' => null],
            BillAnswer::page($page(false), 'bills'),
        );
    }

    /** @return iterable<string, array{mixed}> */
    public static function brokenPages(): iterable
    {
        $info = ['hasNextPage' => false, 'endCursor' => null];
        yield 'nothing' => [null];
        yield 'no page info' => [['nodes' => [], 'totalCount' => 0]];
        yield 'no count' => [['nodes' => [], 'pageInfo' => $info]];
        yield 'no records' => [['pageInfo' => $info, 'totalCount' => 0]];
        yield 'a record that is none' => [['nodes' => [['id' => 'b'], 'x'], 'pageInfo' => $info, 'totalCount' => 2]];
    }

    #[DataProvider('brokenPages')]
    public function testABrokenPageIsUnavailable(mixed $page): void
    {
        self::assertEquals(BillAnswer::unavailable(), BillAnswer::page(new Reply(['bills' => $page]), 'bills'));
    }

    /** @param array<string, mixed> $payload */
    private static function payload(array $payload): Reply
    {
        return new Reply(['assignBill' => $payload]);
    }
}
