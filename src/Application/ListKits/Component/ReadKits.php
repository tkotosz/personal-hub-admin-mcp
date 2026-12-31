<?php

declare(strict_types=1);

namespace App\Application\ListKits\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\KitAnswer;
use App\Application\Shared\Inventory\KitRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The kits by name, each with what it weighs; or the one asked for, whole. */
final readonly class ReadKits
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListKits', $input->data);
        if (($input->data['whole'] ?? null) === true) {
            $kit = KitAnswer::ofKits()->one($result, 'inventoryKit');

            return $kit instanceof Problem ? $kit : new Reply(['kits' => null, 'kit' => KitRows::whole($kit)]);
        }
        $kits = InventoryAnswer::listed($result, 'inventoryKits');

        return $kits instanceof Problem
            ? $kits
            : new Reply(['kits' => array_map(KitRows::brief(...), $kits), 'kit' => null]);
    }
}
