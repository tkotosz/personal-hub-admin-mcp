<?php

declare(strict_types=1);

namespace App\Application\AddToKit\Component;

use App\Application\Shared\Inventory\KitAnswer;
use App\Application\Shared\Inventory\KitRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The thing added, and the kit as it is now. */
final readonly class AddLine
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $kit = KitAnswer::ofKits()->changed($this->gateway->execute('AddToKit', $input->data), 'addToKit', 'kit');

        return $kit instanceof Problem ? $kit : new Reply(['kit' => KitRows::whole($kit)]);
    }
}
