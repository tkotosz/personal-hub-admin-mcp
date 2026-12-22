<?php

declare(strict_types=1);

namespace App\Application\GetUploadUrl\Component;

use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckName
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'name' => FileInput::name(...),
            'mediaType' => FileInput::mediaType(...),
        ], ['name']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
