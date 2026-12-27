<?php

declare(strict_types=1);

namespace App\Application\SharePage\Component;

use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** How long a new link works is never left open: a number of days, or null for never. */
final readonly class CheckPage
{
    public const int MAX_DAYS = 3650;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'fileId' => InventoryInput::text(FileInput::MAX_ID),
            'expiresInDays' => InventoryInput::between(1, self::MAX_DAYS),
            'replaces' => InventoryInput::text(InventoryInput::MAX_ADDRESS),
        ], ['fileId']);
        if ($given instanceof Problem) {
            return $given;
        }
        if (isset($given['replaces'])) {
            return isset($given['expiresInDays'])
                ? new Problem('invalid_input', 'A link that gets a new version keeps its end: leave expiresInDays out.')
                : new Input($given);
        }

        return array_key_exists('expiresInDays', $input->data)
            ? new Input($given + ['expiresInDays' => null])
            : new Problem('invalid_input', 'expiresInDays is required for a new link: agree with the owner on when it '
                . 'ends (null only when they said never).');
    }
}
