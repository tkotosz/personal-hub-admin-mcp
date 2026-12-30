<?php

declare(strict_types=1);

namespace App\Application\SetSpotRoute\Component;

use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The spot with its new line, moved to where that starts. */
final readonly class DrawLine
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $spot = SpotAnswer::explore()->changed(
            $this->gateway->execute('SetSpotRoute', $input->data),
            'setSpotRoute',
            'spot',
        );

        return $spot instanceof Problem ? $spot : new Reply(['spot' => SpotAnswer::spot($spot)]);
    }
}
