<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Agent;
use App\Domain\Caller;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use RuntimeException;

final readonly class CallerContext implements Context
{
    public function __construct(private Caller $caller)
    {
    }

    #[Given(':name is signed in')]
    public function signedIn(string $name): void
    {
        $this->caller->signIn(match ($name) {
            'Claude' => Agent::Claude,
            'ChatGPT' => Agent::ChatGpt,
            'Gemini' => Agent::Gemini,
            'Muse' => Agent::Muse,
            default => throw new RuntimeException("Unknown agent $name"),
        });
    }
}
