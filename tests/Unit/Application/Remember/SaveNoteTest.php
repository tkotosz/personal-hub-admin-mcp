<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Remember;

use App\Application\Remember\Component\SaveNote;
use App\Application\Remember\Data\AuthoredNote;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\TestCase;

final class SaveNoteTest extends TestCase
{
    public function testAnUnconfirmedWriteIsNotRetried(): void
    {
        $id = BrainMemoryId::from('owner/aaaaaaaa-0000-0000-0000-000000000001');
        self::assertInstanceOf(BrainMemoryId::class, $id);
        $note = AuthoredNote::from($id, 'Fixture note');
        self::assertInstanceOf(AuthoredNote::class, $note);
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::once())->method('execute')->willReturn(new Reply([
            'addBrainNote' => ['actionId' => null, 'userErrors' => []],
        ]));

        $result = new SaveNote($gateway)($note);
        self::assertInstanceOf(Problem::class, $result);
        self::assertSame('uncertain', $result->kind);
    }
}
