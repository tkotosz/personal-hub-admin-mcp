<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Agent;
use App\Domain\Caller;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\Correlation;
use App\Infrastructure\InMemoryGateway;
use App\Infrastructure\Operations;
use App\Infrastructure\RegisteredGateway;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\json_decode;

final class GatewayTest extends TestCase
{
    private const string URL = 'http://gateway-admin/internal/admin-mcp/graphql';

    private static function real(
        MockHttpClient $http,
        string $secret = '',
        string $url = self::URL,
        ?Correlation $correlation = null,
        Agent $agent = Agent::Claude,
    ): RegisteredGateway {
        return new RegisteredGateway(
            $http,
            $url,
            $secret === '' ? str_repeat('a', 64) : $secret,
            $correlation ?? new Correlation(),
            new Operations(dirname(__DIR__) . '/fixtures/manifest.json'),
            new Caller($agent),
        );
    }

    /** @param list<MockResponse> $responses the answers in turn; a request past them fails the test */
    private static function answering(array $responses): MockHttpClient
    {
        return new MockHttpClient(static function () use (&$responses): MockResponse {
            return array_shift($responses) ?? throw new LogicException('Unexpected request.');
        });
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

    public function testConfiguredOnlyWithTheInternalEntryAndALongSecret(): void
    {
        $http = new MockHttpClient();
        self::assertTrue(self::real($http, str_repeat('s', 32))->configured());
        self::assertFalse(self::real($http, str_repeat('s', 31))->configured());
        self::assertFalse(self::real($http, url: 'http://gateway-admin/graphql')->configured());
    }

    public function testAnUnconfiguredGatewaySendsNothing(): void
    {
        $http = self::answering([]);
        $problem = self::real($http, str_repeat('s', 31))->execute('Search', ['query' => 'bike']);
        self::assertEquals(new Problem('unavailable', 'Operation is not enabled.'), $problem);
        self::assertSame(0, $http->getRequestsCount());
    }

    public function testSendsTheRegisteredIdWithServiceCredentialsAndCorrelation(): void
    {
        $sent = new MockResponse('{"data":{"search":[]}}');
        $correlation = new Correlation();
        self::real(self::answering([$sent]), str_repeat('s', 40), correlation: $correlation)->execute('Search', []);
        $options = $sent->getRequestOptions();
        $headers = $options['normalized_headers'];
        self::assertIsArray($headers);
        self::assertSame(['Authorization: Bearer ' . str_repeat('s', 40)], $headers['authorization']);
        self::assertSame(['X-Correlation-Id: ' . $correlation->id], $headers['x-correlation-id']);
        self::assertSame(['traceparent: ' . $correlation->traceparent()], $headers['traceparent']);
        self::assertSame([0, 10.0, 12.0], [$options['max_redirects'], $options['timeout'], $options['max_duration']]);
        $id = 'sha256:' . hash('sha256', Operations::document('Search'));
        self::assertSame('{"id":"' . $id . '","variables":{}}', $options['body']);
    }

    public function testSaysWhichAgentIsCalling(): void
    {
        foreach ([Agent::Claude, Agent::ChatGpt, Agent::Gemini, Agent::Muse] as $agent) {
            $sent = new MockResponse('{"data":{"search":[]}}');
            self::real(self::answering([$sent]), agent: $agent)->execute('Search', []);
            $headers = $sent->getRequestOptions()['normalized_headers'];
            self::assertIsArray($headers);
            self::assertSame(["X-Hub-Client: $agent->value"], $headers['x-hub-client']);
        }
    }

    public function testAWriteIsGivenAMinute(): void
    {
        $sent = new MockResponse('{"data":{"createAutomationReminder":{}}}');
        self::real(self::answering([$sent]))->execute('SetReminder', []);
        $options = $sent->getRequestOptions();
        self::assertSame([60.0, 60.0], [$options['timeout'], $options['max_duration']]);
    }

    /** @return iterable<string, array{int}> */
    public static function transientStatuses(): iterable
    {
        yield 'bad gateway' => [502];
        yield 'unavailable' => [503];
        yield 'gateway timeout' => [504];
    }

    #[DataProvider('transientStatuses')]
    public function testAReadIsTriedTwiceOnATransientStatus(int $status): void
    {
        $http = self::answering([
            new MockResponse('', ['http_code' => $status]),
            new MockResponse('', ['http_code' => $status]),
        ]);
        self::assertEquals(
            new Problem('unavailable', 'Hub could not complete this read. Try again later.'),
            self::real($http)->execute('Search', []),
        );
        self::assertSame(2, $http->getRequestsCount());
    }

    public function testAReadIsTriedAgainAfterATransportFailure(): void
    {
        $http = self::answering([
            new MockResponse('', ['error' => 'connection reset']),
            new MockResponse('{"data":{"search":[]}}'),
        ]);
        self::assertEquals(new Reply(['search' => []]), self::real($http)->execute('Search', []));
        self::assertSame(2, $http->getRequestsCount());
    }

    /** @return iterable<string, array{int}> */
    public static function finalStatuses(): iterable
    {
        yield 'refused' => [401];
        yield 'not implemented' => [501];
        yield 'version not supported' => [505];
    }

    #[DataProvider('finalStatuses')]
    public function testAReadIsNotRetriedOnAFinalStatus(int $status): void
    {
        $http = self::answering([new MockResponse('', ['http_code' => $status])]);
        self::assertInstanceOf(Problem::class, self::real($http)->execute('Search', []));
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testAWriteIsSentOnceAndAFailureIsUncertain(): void
    {
        $http = self::answering([new MockResponse('', ['http_code' => 503])]);
        self::assertEquals(
            new Problem('uncertain', 'Check the target before retrying. The change may already be saved.'),
            self::real($http)->execute('SetReminder', []),
        );
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testAWriteThatIsTooLargeSavesNothing(): void
    {
        $http = self::answering([new MockResponse('', ['http_code' => 413])]);
        self::assertEquals(
            new Problem('invalid_input', 'That is too much at once: nothing was saved.'),
            self::real($http)->execute('SetReminder', []),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function unusablePayloads(): iterable
    {
        yield 'errors beside data' => ['{"errors":[{"message":"partial"}],"data":{"search":[]}}'];
        yield 'no data' => ['{"data":null}'];
        yield 'empty data' => ['{"data":{}}'];
        yield 'data without field names' => ['{"data":["search"]}'];
    }

    #[DataProvider('unusablePayloads')]
    public function testAnUnusablePayloadIsAProblemAndNotRetried(string $body): void
    {
        $http = self::answering([new MockResponse($body)]);
        self::assertEquals(
            new Problem('unavailable', 'Hub could not complete this read. Try again later.'),
            self::real($http)->execute('Search', []),
        );
        self::assertSame(1, $http->getRequestsCount());
    }
}
