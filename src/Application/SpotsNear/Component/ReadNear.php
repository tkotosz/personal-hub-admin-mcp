<?php

declare(strict_types=1);

namespace App\Application\SpotsNear\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Spots\SpotAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The spot asked about, and those near it, the nearest first. */
final readonly class ReadNear
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $explore = SpotAnswer::explore();
        $result = $this->gateway->execute('SpotsNear', $input->data);
        // the service gives an empty list for a spot that is not there, which would read as "nothing is near"
        $spot = $explore->one($result, 'spot');
        if ($spot instanceof Problem) {
            return $spot;
        }
        /** @var Reply $result */
        $near = InventoryAnswer::rows($result->data['spotsNear'] ?? null);

        return $near === null ? $explore->unavailable() : new Reply([
            'spot' => SpotAnswer::spot($spot),
            'near' => array_map(self::near(...), $near),
        ]);
    }

    /**
     * @param array<mixed> $near
     * @return array<string, mixed>
     */
    private static function near(array $near): array
    {
        $spot = $near['spot'] ?? null;

        return [
            'spot' => is_array($spot) ? SpotAnswer::spot($spot) : null,
            ...Fields::only($near, ['meters', 'alongMeters', 'alongSpotMeters']),
        ];
    }
}
