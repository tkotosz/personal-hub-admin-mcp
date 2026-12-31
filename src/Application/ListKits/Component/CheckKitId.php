<?php

declare(strict_types=1);

namespace App\Application\ListKits\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Inventory\KitInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The kit to read whole; without one, all of them in short. */
final readonly class CheckKitId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, ['kitId' => KitInput::id()]);

        return $given instanceof Problem ? $given : new Input([
            'id' => $given['kitId'] ?? '',
            'whole' => isset($given['kitId']),
        ]);
    }
}
