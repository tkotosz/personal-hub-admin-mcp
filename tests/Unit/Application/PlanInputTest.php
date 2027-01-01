<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Trips\PlanInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlanInputTest extends TestCase
{
    /** @return iterable<string, array{callable(mixed, string): mixed, mixed}> */
    public static function takes(): iterable
    {
        yield 'the first day' => [PlanInput::dayNumber(), 1];
        yield 'the last day' => [PlanInput::dayNumber(), 60];
        yield 'the first place' => [PlanInput::counted(), 0];
        yield 'the largest number' => [PlanInput::counted(), 2_147_483_647];
        yield 'the longest ID' => [PlanInput::id(), str_repeat('a', 200)];
    }

    #[DataProvider('takes')]
    public function testAValidValueIsGivenAsItIs(callable $check, mixed $value): void
    {
        self::assertSame($value, $check($value, 'it'));
    }

    /** @return iterable<string, array{callable(mixed, string): mixed, mixed}> */
    public static function refuses(): iterable
    {
        yield 'no day' => [PlanInput::dayNumber(), 0];
        yield 'a day too far' => [PlanInput::dayNumber(), 61];
        yield 'a place before the first' => [PlanInput::counted(), -1];
        yield 'a number too large' => [PlanInput::counted(), 2_147_483_648];
        yield 'an ID too long' => [PlanInput::id(), str_repeat('a', 201)];
    }

    #[DataProvider('refuses')]
    public function testAnInvalidValueIsRefusedByName(callable $check, mixed $value): void
    {
        $problem = $check($value, 'it');

        self::assertInstanceOf(Problem::class, $problem);
        self::assertSame('invalid_input', $problem->kind);
        self::assertStringStartsWith('it must be', $problem->message);
    }
}
