<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * The agents that work with the owner through this server, each named as its client at the identity
 * provider and as the hub knows it (`x-hub-client`, an event's `actor`). One agent is one client,
 * which one of its programs signs in with: the provider keeps a single login per client.
 */
enum Agent: string
{
    case Claude = 'claude';
    case ChatGpt = 'chatgpt';
    case Gemini = 'gemini';
    case Muse = 'muse';

    /** Its own mind, as Brain names it. */
    public function mind(): string
    {
        return strtoupper($this->value);
    }
}
