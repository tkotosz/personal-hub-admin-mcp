<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use PHPUnit\Framework\TestCase;

final class InMemoryGatewayTest extends TestCase
{
    public function testQueuedAnswersComeInTurnThenTheFixedOne(): void
    {
        $gateway = new InMemoryGateway();
        $gateway->queue['Link'] = [new Reply(['n' => 1]), new Reply(['n' => 2])];
        $gateway->answers['Link'] = new Reply(['n' => 3]);

        self::assertEquals(new Reply(['n' => 1]), $gateway->execute('Link', []));
        self::assertEquals(new Reply(['n' => 2]), $gateway->execute('Link', []));
        self::assertEquals(new Reply(['n' => 3]), $gateway->execute('Link', []));
    }

    public function testEveryCallIsKeptWithItsOperation(): void
    {
        $gateway = new InMemoryGateway();
        $gateway->answers['Search'] = new Reply([]);

        $gateway->execute('Search', ['query' => 'bike']);
        $unknown = $gateway->execute('Other', ['a' => 1]);

        self::assertSame([['Search', ['query' => 'bike']], ['Other', ['a' => 1]]], $gateway->calls);
        self::assertSame(['a' => 1], $gateway->variables);
        self::assertEquals(new Problem('unavailable', 'No response configured.'), $unknown);
    }
}
