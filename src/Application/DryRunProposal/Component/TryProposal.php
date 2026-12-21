<?php

declare(strict_types=1);

namespace App\Application\DryRunProposal\Component;

use App\Application\Shared\Bounded;
use App\Application\Shared\BrainPayload;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class TryProposal
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        // a read: nothing is written, so it may be tried again
        $payload = BrainPayload::read(
            $this->gateway->execute('DryRunProposal', ['input' => $input->data]),
            'brainDryRunProposal',
            false,
        );
        if ($payload instanceof Problem) {
            return $payload;
        }
        $run = $payload['dryRun'] ?? null;
        if (!is_array($run) || !is_string($run['outcome'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }

        return new Reply(Bounded::row($run, ['outcome', 'reasons', 'memoryId', 'choices']));
    }
}
