<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Events;

use App\Domain\Agent;
use App\Domain\Caller;
use App\Infrastructure\Correlation;
use App\Infrastructure\Events\FromTheRequest;
use App\Infrastructure\Events\SentAtOnce;
use App\Infrastructure\Events\ToolCalls;
use CloudEvents\V1\CloudEventInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Publisher;

use function Safe\file_get_contents;
use function Safe\ini_set;
use function Safe\tempnam;
use function Safe\unlink;

final class ToolCallsTest extends TestCase
{
    #[DataProvider('outcomes')]
    public function testACallIsAnnouncedWithItsToolAndHowItWent(string $outcome, string $status): void
    {
        $broker = new class implements Publisher {
            /** @var list<CloudEventInterface> */
            public array $events = [];

            public function publish(CloudEventInterface $event): void
            {
                $this->events[] = $event;
            }
        };
        $correlation = new Correlation();

        self::calls(static fn (): Publisher => $broker, $correlation)->announce('read_memory', $outcome);

        self::assertCount(1, $broker->events);
        [$event] = $broker->events;
        self::assertSame('admin-mcp', $event->getSource());
        self::assertSame('admin-mcp.tool.called', $event->getType());
        self::assertSame('read_memory', $event->getSubject());
        self::assertSame(
            ['tool' => 'read_memory', 'outcome' => $outcome, 'status' => $status],
            $event->getData(),
        );
        self::assertSame($correlation->id, $event->getExtension('correlationid'));
        self::assertSame('gemini', $event->getExtension('actor'));
        self::assertSame($correlation->traceparent(), $event->getExtension('traceparent'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function outcomes(): iterable
    {
        yield 'answered' => ['ok', 'SUCCEEDED'];
        yield 'the hub did not answer' => ['unavailable', 'FAILED'];
        yield 'nobody knows whether it was done' => ['uncertain', 'FAILED'];
        yield 'asked for what is not there' => ['not_found', 'REFUSED'];
        yield 'asked wrongly' => ['invalid_input', 'REFUSED'];
    }

    public function testABrokerThatIsDownChangesNothing(): void
    {
        $correlation = new Correlation();
        $calls = self::calls(static fn (): Publisher => throw new RuntimeException('no broker'), $correlation);

        self::assertStringContainsString(
            "Tool call $correlation->id was not announced: no broker",
            self::logged($calls),
        );
    }

    public function testWithoutABrokerNothingIsAnnounced(): void
    {
        self::assertSame('', self::logged(new ToolCalls(null, new Correlation())));
    }

    /** What a call announced writes to PHP's log. */
    private static function logged(ToolCalls $calls): string
    {
        $log = tempnam(sys_get_temp_dir(), 'log');
        $before = ini_set('error_log', $log);
        try {
            $calls->announce('search', 'ok');

            return file_get_contents($log);
        } finally {
            ini_set('error_log', $before);
            unlink($log);
        }
    }

    /** @param callable(): Publisher $connect */
    private static function calls(callable $connect, Correlation $correlation): ToolCalls
    {
        return new ToolCalls(
            new EventRecorder(new SentAtOnce($connect(...)), 'admin-mcp', [
                new FromTheRequest($correlation, new Caller(Agent::Gemini)),
            ]),
            $correlation,
        );
    }
}
