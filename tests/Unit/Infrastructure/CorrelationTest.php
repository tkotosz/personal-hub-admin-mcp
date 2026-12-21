<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Infrastructure\Correlation;
use PHPUnit\Framework\TestCase;

final class CorrelationTest extends TestCase
{
    public function testEachRequestGetsItsOwn128BitId(): void
    {
        $id = new Correlation()->id;
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $id);
        self::assertNotSame($id, new Correlation()->id);
    }
}
