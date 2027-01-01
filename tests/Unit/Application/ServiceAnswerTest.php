<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\ServiceAnswer;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServiceAnswerTest extends TestCase
{
    public function testARefusalKeepsTheReasonAndSaysWhatToDo(): void
    {
        self::assertEquals(
            new Problem('conflict', 'Nothing was changed (TAKEN): Because. Choose another name.'),
            self::refused(['code' => 'TAKEN', 'message' => 'Because.']),
        );
        self::assertEquals(
            new Problem('invalid_input', 'Nothing was changed (OTHER): Because. Correct the request and try again.'),
            self::refused(['code' => 'OTHER', 'message' => 'Because']),
        );
    }

    public function testARefusalSaysWhereOnlyWhenItIsAskedTo(): void
    {
        $error = ['code' => 'OTHER', 'message' => 'Because.', 'path' => ['input', 'groups', '2', 'bag']];
        $result = new Reply(['save' => ['userErrors' => [$error]]]);
        $silent = new Reply(['save' => ['userErrors' => [['path' => null] + $error]]]);
        $end = ': Because. Correct the request and try again.';
        $answer = new ServiceAnswer('made-up', '', [], saysWhere: true);

        self::assertEquals(
            new Problem('invalid_input', "Nothing was changed (OTHER at input.groups.2.bag)$end"),
            $answer->changed($result, 'save', 'record'),
        );
        self::assertEquals(
            new Problem('invalid_input', "Nothing was changed (OTHER)$end"),
            $answer->changed($silent, 'save', 'record'),
        );
        self::assertEquals(
            new Problem('invalid_input', "Nothing was changed (OTHER)$end"),
            self::answer()->changed($result, 'save', 'record'),
        );
    }

    public function testEveryReasonIsSaidWhereAnInputIsLong(): void
    {
        $errors = [
            ['code' => 'TAKEN', 'message' => 'Because.', 'path' => ['a']],
            ['code' => 'OTHER', 'message' => 'So.', 'path' => ['b', '1']],
        ];
        $answer = new ServiceAnswer('made-up', '', ['TAKEN' => ['conflict', 'Choose another.']], saysWhere: true);

        self::assertEquals(
            new Problem('conflict', 'Nothing was changed (TAKEN at a): Because. (OTHER at b.1): So. Choose another.'),
            $answer->changed(new Reply(['save' => ['userErrors' => $errors]]), 'save', 'record'),
        );
        $many = $answer->changed(new Reply(['save' => ['userErrors' => array_fill(0, 21, $errors[1])]]), 'save', 'r');
        self::assertInstanceOf(Problem::class, $many);
        self::assertSame(20, substr_count($many->message, 'So.'));
        $few = self::answer()->changed(new Reply(['save' => ['userErrors' => $errors]]), 'save', 'record');
        self::assertEquals(new Problem('conflict', 'Nothing was changed (TAKEN): Because. Choose another name.'), $few);
    }

    public function testALongReasonIsCutAndAMissingOneSaidSo(): void
    {
        $long = self::refused(['code' => 'OTHER', 'message' => str_repeat('é', 301)]);
        self::assertInstanceOf(Problem::class, $long);
        self::assertStringContainsString(' ' . str_repeat('é', 300) . '. ', $long->message);

        $silent = self::refused(['code' => 'OTHER']);
        self::assertInstanceOf(Problem::class, $silent);
        self::assertStringContainsString('No reason given. ', $silent->message);
    }

    /** @return iterable<string, array{Reply|Problem}> */
    public static function unconfirmed(): iterable
    {
        yield 'no answer' => [new Problem('uncertain', 'Check the target.')];
        yield 'no payload' => [new Reply(['other' => []])];
        yield 'no word on errors' => [new Reply(['save' => ['record' => ['id' => 'r']]])];
        yield 'an error without a code' => [new Reply(['save' => ['userErrors' => [['message' => 'Because.']]]])];
        yield 'an error that is none' => [new Reply(['save' => ['userErrors' => ['x' => 'y']]])];
        yield 'no record' => [new Reply(['save' => ['record' => null, 'userErrors' => []]])];
    }

    #[DataProvider('unconfirmed')]
    public function testAChangeThatIsNotConfirmedIsUncertain(Reply|Problem $result): void
    {
        self::assertEquals(
            new Problem('uncertain', 'The change may already be saved. Look first.'),
            self::answer()->changed($result, 'save', 'record'),
        );
    }

    public function testARecordOrAPageIsThereOrNotOrUnavailable(): void
    {
        $answer = self::answer();
        $unavailable = new Problem('unavailable', 'The made-up service gave no usable answer. Try again shortly.');
        $page = ['nodes' => [['id' => 'r']], 'totalCount' => 1, 'pageInfo' => ['hasNextPage' => false]];

        self::assertSame(['id' => 'r'], $answer->one(new Reply(['record' => ['id' => 'r']]), 'record'));
        self::assertEquals(
            new Problem('not_found', 'No such record. Find it.'),
            $answer->one(new Reply(['record' => null]), 'record'),
        );
        self::assertEquals($unavailable, $answer->one(new Reply(['other' => null]), 'record'));
        self::assertEquals($unavailable, $answer->one(new Reply(['record' => 'r']), 'record'));
        self::assertSame(
            ['nodes' => [['id' => 'r']], 'totalCount' => 1, 'nextCursor' => null],
            $answer->page(new Reply(['records' => $page]), 'records'),
        );
        self::assertEquals($unavailable, $answer->page(new Reply(['records' => null]), 'records'));
    }

    public function testAListIsReadOrRefusedOrUnavailable(): void
    {
        $answer = self::answer();
        $unavailable = new Problem('unavailable', 'The made-up service gave no usable answer. Try again shortly.');
        $read = static fn(mixed $found): array|Problem => $answer->read(new Reply(['find' => $found]), 'find', 'rows');

        self::assertSame([['id' => 'r']], $read(['rows' => [['id' => 'r']], 'userErrors' => []]));
        self::assertEquals(
            new Problem('conflict', 'Nothing was read (TAKEN): Because. Choose another name.'),
            $read(['rows' => [], 'userErrors' => [['code' => 'TAKEN', 'message' => 'Because.']]]),
        );
        self::assertEquals($unavailable, $read(['rows' => [], 'userErrors' => [['message' => 'Because.']]]));
        self::assertEquals($unavailable, $read(['rows' => [], 'userErrors' => ['x' => 'y']]));
        self::assertEquals($unavailable, $read(['rows' => []]));
        self::assertEquals($unavailable, $read(['userErrors' => []]));
        self::assertEquals($unavailable, $read(null));
        self::assertEquals($unavailable, $answer->read(new Reply([]), 'find', 'rows'));
    }

    public function testAnotherProblemOfTheGatewayIsKept(): void
    {
        $problem = new Problem('unavailable', 'Operation is not enabled.');

        self::assertSame($problem, self::answer()->changed($problem, 'save', 'record'));
        self::assertSame($problem, self::answer()->one($problem, 'record'));
        self::assertSame($problem, self::answer()->read($problem, 'find', 'rows'));
        self::assertSame($problem, self::answer()->page($problem, 'records'));
    }

    /**
     * @param array<string, string> $error
     * @return array<mixed>|Problem
     */
    private static function refused(array $error): array|Problem
    {
        return self::answer()->changed(
            new Reply(['save' => ['record' => null, 'userErrors' => [$error]]]),
            'save',
            'record',
        );
    }

    private static function answer(): ServiceAnswer
    {
        return new ServiceAnswer('made-up', 'Look first.', [
            'TAKEN' => ['conflict', 'Choose another name.'],
            'NOT_FOUND' => ['not_found', 'Find it.'],
        ]);
    }
}
