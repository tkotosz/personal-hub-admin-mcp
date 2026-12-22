<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Caller;

/**
 * The minds as an agent names them: the owner's and its own. Brain has a mind for each agent, and the
 * tools never name another one's.
 */
final readonly class Minds
{
    public const string OWNER = 'OWNER';
    public const string OWN = 'OWN';
    public const string ALL = 'ALL';

    public const string DESCRIPTION = 'OWNER: the owner\'s life. OWN: your own know-how about working with the owner.';

    public function __construct(private Caller $caller)
    {
    }

    /** The mind as Brain names it. */
    public function inBrain(string $mind): string
    {
        return $mind === self::OWN ? $this->caller->agent()->mind() : $mind;
    }
}
