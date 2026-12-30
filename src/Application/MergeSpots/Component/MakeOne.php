<?php

declare(strict_types=1);

namespace App\Application\MergeSpots\Component;

use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The spot that stays, with what the other one had. */
final readonly class MakeOne
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $spot = SpotAnswer::explore()->changed(
            $this->gateway->execute('MergeSpots', $input->data),
            'mergeSpots',
            'spot',
        );

        return $spot instanceof Problem ? $spot : new Reply(['spot' => SpotAnswer::spot($spot)]);
    }
}
