<?php

declare(strict_types=1);

namespace App\Application\BrowseFiles\Component;

use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckFolder
{
    public const int MAX_PAGE = 100;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'path' => FileInput::folder(...),
            'first' => InventoryInput::between(1, self::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['first' => 50]);
    }
}
