<?php

declare(strict_types=1);

namespace App\Application\AddToKit\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Inventory\KitInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The kit, the group and the thing: an item, or something in words. */
final readonly class CheckLine
{
    public function __invoke(Input $input): Input|Problem
    {
        $place = InventoryInput::given(
            $input->data,
            ['kitId' => KitInput::id(), 'group' => KitInput::name()],
            ['kitId', 'group'],
        );
        if ($place instanceof Problem) {
            return $place;
        }
        $line = KitInput::line($input->data, 'The thing');

        return $line instanceof Problem ? $line : new Input(['input' => $place + ['line' => $line]]);
    }
}
