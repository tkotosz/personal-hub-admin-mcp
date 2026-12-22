<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * The agents that work with the owner through this server, each named as its client at the identity
 * provider and as the hub knows it (`x-hub-client`, an event's `actor`). One agent is one client,
 * whichever of its programs signs in.
 */
enum Agent: string
{
    case Claude = 'claude';
    case ChatGpt = 'chatgpt';
    case Gemini = 'gemini';

    /** Its own mind, as Brain names it. */
    public function mind(): string
    {
        return strtoupper($this->value);
    }
}
