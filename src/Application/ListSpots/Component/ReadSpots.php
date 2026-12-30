<?php

declare(strict_types=1);

namespace App\Application\ListSpots\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The spots, the one saved last first. */
final readonly class ReadSpots
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListSpots', $input->data);
        if ($result instanceof Problem) {
            return $result;
        }
        $spots = InventoryAnswer::rows($result->data['spots'] ?? null);

        return $spots === null
            ? SpotAnswer::explore()->unavailable()
            : new Reply(['spots' => array_map(SpotAnswer::spot(...), $spots)]);
    }
}
