<?php

declare(strict_types=1);

namespace App\Infrastructure\Events;

use App\Infrastructure\Correlation;
use Throwable;
use Tkotosz\CloudEventsOutbox\EventRecorder;

use function Safe\error_log;

/**
 * Every tool call told to the hub: `admin-mcp.tool.called`, its subject the tool, its data the tool and
 * how it went. Never the arguments or the answer. The call is done by then, so a broker that does
 * not take the event changes nothing: the event is lost, and a line logged.
 */
final readonly class ToolCalls
{
    public const string TYPE = 'admin-mcp.tool.called';

    /** @param EventRecorder|null $events null where the server has no message broker */
    public function __construct(private ?EventRecorder $events, private Correlation $correlation)
    {
    }

    /** @param string $outcome `ok`, or the kind of the problem the call answered with */
    public function announce(string $tool, string $outcome): void
    {
        try {
            $this->events?->record(self::TYPE, $tool, [
                'tool' => $tool,
                'outcome' => $outcome,
                // failed: the hub did not do it, or may not have; refused: the call asked for what cannot be
                'status' => match ($outcome) {
                    'ok' => 'SUCCEEDED',
                    'unavailable', 'uncertain' => 'FAILED',
                    default => 'REFUSED',
                },
            ]);
        } catch (Throwable $e) {
            error_log('Tool call ' . $this->correlation->id . ' was not announced: ' . $e->getMessage());
        }
    }
}
