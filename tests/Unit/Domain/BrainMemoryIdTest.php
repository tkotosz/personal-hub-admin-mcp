<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Agent;
use App\Domain\BrainMemoryId;
use App\Domain\Problem;
use PHPUnit\Framework\TestCase;

final class BrainMemoryIdTest extends TestCase
{
    public function testTheIdCanonicalizesUuidLetters(): void
    {
        $id = BrainMemoryId::from('owner/AAAAAAAA-0000-0000-0000-000000000001');
        self::assertInstanceOf(BrainMemoryId::class, $id);
        self::assertSame('owner/aaaaaaaa-0000-0000-0000-000000000001', $id->asString());
    }

    public function testTheIdRejectsUnqualifiedTitlesAndTrailingNewline(): void
    {
        $problem = new Problem('invalid_input', 'Use the exact owner/<uuid> memory ID.');
        self::assertEquals($problem, BrainMemoryId::from('Bicycle'));
        self::assertEquals($problem, BrainMemoryId::from("owner/aaaaaaaa-0000-0000-0000-000000000001\n"));
        self::assertEquals($problem, BrainMemoryId::from(null));
    }

    public function testAMemoryOfAnyMindIsNamedByItsMind(): void
    {
        foreach (['owner', ...array_column(Agent::cases(), 'value')] as $mind) {
            $id = BrainMemoryId::fromAnyMind("$mind/AAAAAAAA-0000-0000-0000-000000000001");
            self::assertInstanceOf(BrainMemoryId::class, $id);
            self::assertSame("$mind/aaaaaaaa-0000-0000-0000-000000000001", $id->asString());
        }
        self::assertEquals(
            new Problem('invalid_input', 'Use the exact memory ID, as the tools give it (owner/<uuid>).'),
            BrainMemoryId::fromAnyMind('other/aaaaaaaa-0000-0000-0000-000000000001'),
        );
    }
}
