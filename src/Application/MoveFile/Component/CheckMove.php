<?php

declare(strict_types=1);

namespace App\Application\MoveFile\Component;

use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckMove
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'fileId' => InventoryInput::text(FileInput::MAX_ID),
            'to' => FileInput::path(...),
        ], ['fileId', 'to']);

        return $given instanceof Problem ? $given : new Input(['id' => $given['fileId'], 'to' => $given['to']]);
    }
}
