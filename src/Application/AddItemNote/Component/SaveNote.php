<?php

declare(strict_types=1);

namespace App\Application\AddItemNote\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Inventory\InventoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The note or the web page saved, with its ID. */
final readonly class SaveNote
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $given = $input->data['input'];
        [$operation, $field] = is_array($given) && isset($given['url'])
            ? ['AddItemLink', 'addItemLink']
            : ['AddItemNote', 'addItemNote'];
        $saved = InventoryAnswer::entry($this->gateway->execute($operation, $input->data), $field);

        return $saved instanceof Problem ? $saved : new Reply([
            'item' => InventoryRows::named($saved['item']),
            'entry' => InventoryRows::entry($saved['entry']),
        ]);
    }
}
