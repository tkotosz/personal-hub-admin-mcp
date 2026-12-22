<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InventoryAnswerTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> the code, the kind, the next step */
    public static function refusals(): iterable
    {
        yield 'gone from the inventory' => ['NOT_FOUND', 'not_found', 'Find its current ID with find_items'];
        yield 'gone already' => ['ALREADY_GONE', 'conflict', 'the owner can mark it in use again in Admin.'];
        yield 'any other' => ['INVALID_MONEY', 'invalid_input', 'Correct the request and try again.'];
    }

    #[DataProvider('refusals')]
    public function testARefusalKeepsTheReasonAndSaysWhatToDo(string $code, string $kind, string $next): void
    {
        $problem = self::changed(['item' => null, 'userErrors' => [['code' => $code, 'message' => 'Because.']]]);

        self::assertInstanceOf(Problem::class, $problem);
        self::assertSame($kind, $problem->kind);
        self::assertStringStartsWith("Nothing was changed ($code): Because. ", $problem->message);
        self::assertStringContainsString($next, $problem->message);
    }

    public function testALongReasonIsCutAndAMissingOneSaidSo(): void
    {
        $long = self::changed(['userErrors' => [['code' => 'INVALID_TEXT', 'message' => str_repeat('é', 301)]]]);
        self::assertInstanceOf(Problem::class, $long);
        self::assertStringContainsString(' ' . str_repeat('é', 300) . '. ', $long->message);

        $silent = self::changed(['userErrors' => [['code' => 'INVALID_TEXT']]]);
        self::assertInstanceOf(Problem::class, $silent);
        self::assertStringContainsString('No reason given. ', $silent->message);
    }

    /** @return iterable<string, array{Reply|Problem}> */
    public static function unconfirmed(): iterable
    {
        yield 'no answer' => [new Problem('uncertain', 'Check the target.')];
        yield 'no payload' => [new Reply(['other' => []])];
        yield 'no word on errors' => [new Reply(['updateItem' => ['item' => ['id' => 'i']]])];
        yield 'an error without a code' => [new Reply(['updateItem' => ['userErrors' => [['message' => 'Because.']]]])];
        yield 'an error that is none' => [new Reply(['updateItem' => ['userErrors' => ['x' => 'y']]])];
        yield 'no record' => [new Reply(['updateItem' => ['item' => null, 'userErrors' => []]])];
    }

    #[DataProvider('unconfirmed')]
    public function testAChangeThatIsNotConfirmedIsUncertain(Reply|Problem $result): void
    {
        self::assertEquals(InventoryAnswer::uncertain(), InventoryAnswer::changed($result, 'updateItem', 'item'));
        self::assertEquals(InventoryAnswer::uncertain(), InventoryAnswer::entry($result, 'updateItem'));
    }

    public function testAnEntryIsGivenWithItsItem(): void
    {
        $answer = static fn(mixed $item): Reply => new Reply([
            'addItemNote' => ['entry' => ['id' => 'e'], 'item' => $item, 'userErrors' => []],
        ]);

        self::assertSame(
            ['entry' => ['id' => 'e'], 'item' => ['id' => 'i']],
            InventoryAnswer::entry($answer(['id' => 'i']), 'addItemNote'),
        );
        self::assertEquals(InventoryAnswer::uncertain(), InventoryAnswer::entry($answer(null), 'addItemNote'));
    }

    public function testAnotherProblemOfTheGatewayIsKept(): void
    {
        $problem = new Problem('unavailable', 'Operation is not enabled.');

        self::assertSame($problem, InventoryAnswer::changed($problem, 'updateItem', 'item'));
        self::assertSame($problem, InventoryAnswer::one($problem, 'item'));
        self::assertSame($problem, InventoryAnswer::listed($problem, 'itemCategories'));
        self::assertSame($problem, InventoryAnswer::page($problem, 'items'));
    }

    public function testOneRecordIsThereOrNotOrUnavailable(): void
    {
        self::assertSame(['id' => 'i'], InventoryAnswer::one(new Reply(['item' => ['id' => 'i']]), 'item'));
        self::assertEquals(
            new Problem('not_found', 'No such item. Find its current ID with find_items or get_item.'),
            InventoryAnswer::one(new Reply(['item' => null]), 'item'),
        );
        self::assertEquals(InventoryAnswer::unavailable(), InventoryAnswer::one(new Reply(['other' => null]), 'item'));
        self::assertEquals(InventoryAnswer::unavailable(), InventoryAnswer::one(new Reply(['item' => 'i']), 'item'));
    }

    public function testAListIsOneOfRecords(): void
    {
        self::assertSame([['id' => 'c']], InventoryAnswer::listed(new Reply(['list' => [['id' => 'c']]]), 'list'));
        foreach ([null, 'c', [['id' => 'c'], 'c']] as $list) {
            self::assertEquals(
                InventoryAnswer::unavailable(),
                InventoryAnswer::listed(new Reply(['list' => $list]), 'list'),
            );
        }
    }

    public function testAPageHasACursorOnlyWhenThereIsMore(): void
    {
        $page = static fn(bool $more, mixed $cursor = 'c'): array|Problem => InventoryAnswer::page(new Reply([
            'items' => [
                'nodes' => [['id' => 'i']], 'totalCount' => 3,
                'pageInfo' => ['hasNextPage' => $more, 'endCursor' => $cursor],
            ],
        ]), 'items');
        $expected = ['nodes' => [['id' => 'i']], 'totalCount' => 3];

        self::assertSame($expected + ['nextCursor' => 'c'], $page(true));
        self::assertSame($expected + ['nextCursor' => null], $page(false));
        self::assertSame($expected + ['nextCursor' => null], $page(true, 5));
    }

    /** @return iterable<string, array{mixed}> */
    public static function brokenPages(): iterable
    {
        $info = ['hasNextPage' => false, 'endCursor' => null];
        yield 'nothing' => [null];
        yield 'no page info' => [['nodes' => [], 'totalCount' => 0]];
        yield 'no count' => [['nodes' => [], 'pageInfo' => $info]];
        yield 'no records' => [['pageInfo' => $info, 'totalCount' => 0]];
        yield 'a record that is none' => [['nodes' => [['id' => 'i'], 'x'], 'pageInfo' => $info, 'totalCount' => 2]];
    }

    #[DataProvider('brokenPages')]
    public function testABrokenPageIsUnavailable(mixed $page): void
    {
        self::assertEquals(
            InventoryAnswer::unavailable(),
            InventoryAnswer::page(new Reply(['items' => $page]), 'items'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<mixed>|Problem
     */
    private static function changed(array $payload): array|Problem
    {
        return InventoryAnswer::changed(new Reply(['updateItem' => $payload]), 'updateItem', 'item');
    }
}
