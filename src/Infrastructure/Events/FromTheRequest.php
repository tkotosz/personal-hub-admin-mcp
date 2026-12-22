<?php

declare(strict_types=1);

namespace App\Infrastructure\Events;

use App\Domain\Caller;
use App\Infrastructure\Correlation;
use Tkotosz\CloudEventsOutbox\ExtensionProvider;

/** The request's correlation id and trace on its event, and who called: what the call changed in the hub has the same. */
final readonly class FromTheRequest implements ExtensionProvider
{
    public function __construct(private Correlation $correlation, private Caller $caller)
    {
    }

    public function extensions(): array
    {
        return [
            'correlationid' => $this->correlation->id,
            'traceparent' => $this->correlation->traceparent(),
            // personal-hub contract/events.md, "Who did it"
            'actor' => $this->caller->agent()->value,
        ];
    }
}
