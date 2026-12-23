<?php

declare(strict_types=1);

namespace App\Application\Search\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** What the hub's search finds, and beside it what the agent's own mind holds on the same words. */
final readonly class FindResults
{
    public function __construct(private Gateway $gateway, private OwnMind $ownMind)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $found = $this->gateway->execute('Search', $input->data);

        return $found instanceof Problem
            ? $found
            : new Reply(['ownMemories' => $this->ownMind->memoriesFor($input)] + $found->data);
    }
}
