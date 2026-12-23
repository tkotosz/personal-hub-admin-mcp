<?php

declare(strict_types=1);

namespace App\Application\ListSourceItems\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Photos\PhotoInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckSource
{
    public const int MAX_PAGE = 50;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'source' => InventoryInput::text(InventoryInput::MAX_SHORT_TEXT),
            'since' => PhotoInput::moment(...),
            'first' => InventoryInput::between(1, self::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['first' => 20]);
    }
}
