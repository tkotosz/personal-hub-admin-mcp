<?php

declare(strict_types=1);

namespace App\Application\GetPhoto\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Photos\PhotoInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The photo to read. */
final readonly class CheckPhotoId
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given(
            $input->data,
            ['photoId' => InventoryInput::text(PhotoInput::MAX_TEXT)],
            ['photoId'],
        );

        return $given instanceof Problem ? $given : new Input(['id' => $given['photoId']]);
    }
}
