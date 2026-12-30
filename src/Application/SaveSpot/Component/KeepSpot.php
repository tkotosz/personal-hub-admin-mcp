<?php

declare(strict_types=1);

namespace App\Application\SaveSpot\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The spot as it is saved, or those it may be, when nothing was saved for that. */
final readonly class KeepSpot
{
    private const array SAVED = ['CREATED', 'ADDED', 'UNCHANGED'];

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $explore = SpotAnswer::explore();
        $result = $this->gateway->execute('SaveSpot', $input->data);
        // the list, not the spot: there is none when it may be one of the similar ones
        $similar = $explore->changed($result, 'saveSpot', 'similar');
        if ($similar instanceof Problem) {
            return $similar;
        }
        /** @var Reply $result */
        $saved = $result->data['saveSpot'];
        $saved = is_array($saved) ? $saved : [];
        $outcome = $saved['outcome'] ?? null;
        $spot = in_array($outcome, self::SAVED, true) ? $saved['spot'] ?? null : null;
        if (!is_array($spot) && $outcome !== 'SIMILAR') {
            return $explore->uncertain();
        }

        return new Reply([
            'outcome' => $outcome,
            'spot' => is_array($spot) ? SpotAnswer::spot($spot) : null,
            'similar' => array_map(SpotAnswer::spot(...), InventoryAnswer::rows($similar) ?? []),
        ]);
    }
}
