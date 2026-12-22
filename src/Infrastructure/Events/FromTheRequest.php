<?php

declare(strict_types=1);

namespace App\Infrastructure\Events;

use App\Infrastructure\Correlation;
use Tkotosz\CloudEventsOutbox\ExtensionProvider;

/** The request's correlation id and trace on its event, and who called: what the call changed in the hub has the same. */
final readonly class FromTheRequest implements ExtensionProvider
{
    public function __construct(private Correlation $correlation)
    {
    }

    public function extensions(): array
    {
        return [
            'correlationid' => $this->correlation->id,
            'traceparent' => $this->correlation->traceparent(),
            // only Claude calls tools here (personal-hub contract/events.md, "Who did it")
            'actor' => 'claude',
        ];
    }
}
