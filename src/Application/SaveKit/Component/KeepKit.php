<?php

declare(strict_types=1);

namespace App\Application\SaveKit\Component;

use App\Application\Shared\Inventory\KitAnswer;
use App\Application\Shared\Inventory\KitRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The kit saved, as it is now. */
final readonly class KeepKit
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $kit = KitAnswer::ofKits()->changed($this->gateway->execute('SaveKit', $input->data), 'saveKit', 'kit');

        return $kit instanceof Problem ? $kit : new Reply(['kit' => KitRows::whole($kit)]);
    }
}
