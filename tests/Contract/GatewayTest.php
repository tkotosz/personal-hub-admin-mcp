<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\Correlation;
use App\Infrastructure\InMemoryGateway;
use App\Infrastructure\Operations;
use App\Infrastructure\RegisteredGateway;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\json_decode;

final class GatewayTest extends TestCase
{
    private static function real(MockHttpClient $http): RegisteredGateway
    {
        return new RegisteredGateway(
            $http,
            'http://gateway-admin/internal/admin-mcp/graphql',
            str_repeat('a', 64),
            new Correlation(),
            new Operations(dirname(__DIR__) . '/fixtures/manifest.json'),
        );
    }

    /** @return iterable<string,array{Gateway}> */
    public static function gateways(): iterable
    {
        $memory = new InMemoryGateway();
        $memory->answers['Search'] = new Reply(['search' => ['totalCount' => 3]]);
        $memory->answers['SetReminder'] = new Problem('uncertain', 'Verify before retrying.');
        yield 'memory' => [$memory];
        yield 'registered' => [self::real(new MockHttpClient([
            new MockResponse('{"data":{"search":{"totalCount":3}}}'),
            new MockResponse('', ['error' => 'private debug detail']),
        ]))];
    }

    #[DataProvider('gateways')]
    public function testReadAndUncertainWrite(Gateway $gateway): void
    {
        self::assertEquals(
            new Reply(['search' => ['totalCount' => 3]]),
            $gateway->execute('Search', ['query' => 'bike'])
        );
        $problem = $gateway->execute('SetReminder', []);
        self::assertInstanceOf(Problem::class, $problem);
        self::assertSame('uncertain', $problem->kind);
        self::assertStringNotContainsString('private debug detail', $problem->message);
    }

    public function testRetriesOnlyTransientReadFailures(): void
    {
        $ok = new MockResponse('{"data":{"search":[]}}');
        $http = new MockHttpClient([new MockResponse('', ['http_code' => 503]),$ok]);
        $gateway = self::real($http);
        $args = ['query' => 'bike'];
        self::assertEquals(new Reply(['search' => []]), $gateway->execute('Search', $args));
        self::assertSame(2, $http->getRequestsCount());
        $body = $ok->getRequestOptions()['body'];
        self::assertIsString($body);
        $id = 'sha256:' . hash('sha256', Operations::document('Search'));
        self::assertSame(['id' => $id,'variables' => $args], json_decode($body, true));
    }

    public function testNoReplayOrFallback(): void
    {
        foreach (['Search' => 401, 'SetReminder' => 504] as $operation => $status) {
            $http = new MockHttpClient(new MockResponse('', ['http_code' => $status]));
            $gateway = self::real($http);
            self::assertInstanceOf(Problem::class, $gateway->execute($operation, []));
            self::assertSame(1, $http->getRequestsCount());
        }
    }
}
