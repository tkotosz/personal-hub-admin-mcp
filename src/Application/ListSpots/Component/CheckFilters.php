<?php

declare(strict_types=1);

namespace App\Application\ListSpots\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Spots\SpotInput;
use App\Domain\Input;
use App\Domain\Problem;

/** Which spots: those still to visit, unless the others or all are asked for. */
final readonly class CheckFilters
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'been' => BillInput::flag(...),
            'all' => BillInput::flag(...),
            'starred' => BillInput::flag(...),
            'countryCode' => SpotInput::countryCode(...),
            'kind' => InventoryInput::oneOf(SpotInput::KINDS),
            'text' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);
        if ($given instanceof Problem) {
            return $given;
        }
        $filters = $given + ['been' => false];
        // the service gives all when it is not told which
        if (($given['all'] ?? false) === true) {
            unset($filters['been']);
        }
        unset($filters['all']);

        return new Input($filters);
    }
}
