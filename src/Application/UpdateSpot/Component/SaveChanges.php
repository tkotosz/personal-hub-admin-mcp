<?php

declare(strict_types=1);

namespace App\Application\UpdateSpot\Component;

use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The changes saved, and the spot as it is afterwards. */
final readonly class SaveChanges
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $spot = SpotAnswer::explore()->changed(
            $this->gateway->execute('UpdateSpot', $input->data),
            'changeSpot',
            'spot',
        );

        return $spot instanceof Problem ? $spot : new Reply(['spot' => SpotAnswer::spot($spot)]);
    }
}
