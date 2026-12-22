<?php

declare(strict_types=1);

namespace App\Infrastructure\Events;

use Closure;
use CloudEvents\V1\CloudEventInterface;
use Tkotosz\CloudEventsOutbox\Outbox;
use Tkotosz\CloudEventsOutbox\Publisher;

/**
 * An outbox that keeps nothing: an event goes to the broker as it is recorded. This server has no
 * database to keep it in. The connection is made for the event, not before.
 */
final readonly class SentAtOnce implements Outbox
{
    /** @param Closure(): Publisher $connect */
    public function __construct(private Closure $connect)
    {
    }

    public function store(CloudEventInterface $event): void
    {
        ($this->connect)()->publish($event);
    }
}
