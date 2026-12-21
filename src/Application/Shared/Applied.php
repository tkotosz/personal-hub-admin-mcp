<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** A step the brain carried out: what it was, the action recorded (null when nothing needed to change). */
final readonly class Applied
{
    /** @param array<string, mixed> $payload */
    public function __construct(public string $what, public ?string $actionId, public array $payload)
    {
    }
}
