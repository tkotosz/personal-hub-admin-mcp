<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Agent;
use App\Domain\Caller;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CallerTest extends TestCase
{
    public function testTheCallerIsWhoSignedIn(): void
    {
        $caller = new Caller();
        $caller->signIn(Agent::Gemini);

        self::assertSame(Agent::Gemini, $caller->agent());
        self::assertSame('GEMINI', $caller->agent()->mind());
    }

    /** A call nobody signed in for is never counted as an agent's. */
    public function testNobodyIsNoAgent(): void
    {
        $this->expectExceptionObject(new RuntimeException('Nobody is signed in.'));
        new Caller()->agent();
    }
}
