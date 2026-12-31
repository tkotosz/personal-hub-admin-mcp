<?php

declare(strict_types=1);

namespace App\Application\SaveKit\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Inventory\KitInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The kit as it should be. A change needs the version it was read with, so that no other change is lost. */
final readonly class CheckKit
{
    public function __invoke(Input $input): Input|Problem
    {
        $which = InventoryInput::given($input->data, [
            'kitId' => KitInput::id(),
            'version' => InventoryInput::between(1, KitInput::MAX_VERSION),
        ]);
        if ($which instanceof Problem) {
            return $which;
        }
        if (isset($which['kitId']) !== isset($which['version'])) {
            return new Problem(
                'invalid_input',
                'A change needs the kitId and the version from list_kits; a new kit has neither.',
            );
        }
        $kit = InventoryInput::given($input->data, KitInput::kitFields(), ['name']);

        return $kit instanceof Problem ? $kit : new Input([
            'id' => $which['kitId'] ?? null,
            'version' => $which['version'] ?? null,
            'input' => $kit,
        ]);
    }
}
