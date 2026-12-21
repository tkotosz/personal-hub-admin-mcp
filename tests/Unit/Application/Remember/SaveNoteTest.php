<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Remember;

use App\Application\Remember\Component\SaveNote;
use App\Application\Remember\Data\AuthoredNote;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaveNoteTest extends TestCase
{
    private const string MEMORY_ID = 'owner/aaaaaaaa-0000-0000-0000-000000000001';
    private const string TEXT = "A fixture note.\n";

    public function testTheAuthoredNoteIsSubmittedOnceAndReturnsItsReceipt(): void
    {
        $result = $this->save(new Reply(['addBrainNote' => ['actionId' => 'action-1', 'userErrors' => []]]));

        self::assertEquals(new Reply(['memoryId' => self::MEMORY_ID, 'actionId' => 'action-1']), $result);
    }

    /** @return iterable<string, array{Reply|Problem}> */
    public static function unconfirmedWrites(): iterable
    {
        yield 'gateway failure' => [new Problem('unavailable', 'Synthetic transport failure.')];
        yield 'missing payload' => [new Reply([])];
        yield 'invalid payload' => [new Reply(['addBrainNote' => 'invalid'])];
        yield 'invalid errors' => [new Reply(['addBrainNote' => ['actionId' => 'action-1', 'userErrors' => false]])];
        yield 'missing receipt' => [new Reply(['addBrainNote' => ['actionId' => null, 'userErrors' => []]])];
        yield 'blank receipt' => [new Reply(['addBrainNote' => ['actionId' => '  ', 'userErrors' => []]])];
        yield 'contradictory receipt' => [new Reply([
            'addBrainNote' => ['actionId' => 'action-1', 'userErrors' => [['code' => 'NOT_FOUND']]],
        ])];
        yield 'unknown refusal' => [new Reply(['addBrainNote' => ['userErrors' => [['code' => 'UNRECOGNIZED']]]])];
        yield 'malformed refusal' => [new Reply(['addBrainNote' => ['userErrors' => ['malformed']]])];
    }

    #[DataProvider('unconfirmedWrites')]
    public function testAnUnconfirmedWriteIsNotRetried(Reply|Problem $response): void
    {
        self::assertEquals(new Problem(
            'uncertain',
            'The note may already be saved. Check the target memory in Brain before retrying.',
        ), $this->save($response));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function knownRefusals(): iterable
    {
        $missing = 'The owner memory is missing or deleted. Verify the memory ID in Brain.';
        yield 'missing memory' => ['NOT_FOUND', 'not_found', $missing];
        yield 'deleted memory' => ['MEMORY_DELETED', 'not_found', $missing];
        yield 'conflict' => [
            'CHANGED_MEANWHILE', 'conflict',
            'The memory changed while the note was being added. Review the current memory in Brain.',
        ];
        yield 'invalid value' => [
            'INVALID_VALUE', 'invalid_input', 'Brain rejected the note. Verify the target and text.',
        ];
    }

    #[DataProvider('knownRefusals')]
    public function testAnExplicitRefusalIsReported(string $code, string $kind, string $message): void
    {
        $result = $this->save(new Reply([
            'addBrainNote' => ['actionId' => null, 'userErrors' => [['code' => $code]]],
        ]));

        self::assertEquals(new Problem($kind, $message), $result);
    }

    private function save(Reply|Problem $response): Reply|Problem
    {
        $id = BrainMemoryId::from(self::MEMORY_ID);
        self::assertInstanceOf(BrainMemoryId::class, $id);
        $note = AuthoredNote::from($id, self::TEXT);
        self::assertInstanceOf(AuthoredNote::class, $note);
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::once())->method('execute')->with('Remember', [
            'input' => ['memoryId' => self::MEMORY_ID, 'text' => self::TEXT, 'context' => 'Admin MCP'],
        ])->willReturn($response);

        return new SaveNote($gateway)($note);
    }
}
