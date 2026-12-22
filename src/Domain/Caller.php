<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/**
 * The agent whose request this is: the login says who it is, never what a tool is called with. The
 * container is made for each request, so nothing is left of an earlier caller.
 */
final class Caller
{
    public function __construct(private ?Agent $agent = null)
    {
    }

    public function signIn(Agent $agent): void
    {
        $this->agent = $agent;
    }

    public function agent(): Agent
    {
        return $this->agent ?? throw new RuntimeException('Nobody is signed in.');
    }
}
