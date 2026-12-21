<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Remember;

use App\Application\Remember\Data\AuthoredNote;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;
use PHPUnit\Framework\TestCase;

final class AuthoredNoteTest extends TestCase
{
    public function testLengthCountsCharactersAndPreservesAuthoredWhitespace(): void
    {
        $id = BrainMemoryId::from('owner/aaaaaaaa-0000-0000-0000-000000000001');
        self::assertInstanceOf(BrainMemoryId::class, $id);
        $text = ' ' . str_repeat('í', 3998) . "\n";
        $note = AuthoredNote::from($id, $text);
        self::assertInstanceOf(AuthoredNote::class, $note);
        self::assertSame($text, $note->text);
        self::assertInstanceOf(Problem::class, AuthoredNote::from($id, $text . 'í'));
    }

    public function testUnicodeWhitespaceAloneDoesNotMakeANote(): void
    {
        $id = BrainMemoryId::from('owner/aaaaaaaa-0000-0000-0000-000000000001');
        self::assertInstanceOf(BrainMemoryId::class, $id);
        self::assertInstanceOf(Problem::class, AuthoredNote::from($id, "\n\u{00a0}"));
    }
}
