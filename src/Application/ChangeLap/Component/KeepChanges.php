<?php

declare(strict_types=1);

namespace App\Application\ChangeLap\Component;

use App\Application\Shared\Lakes\LakeAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The lake with its laps as they are now. */
final readonly class KeepChanges
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        return LakeAnswer::changed($this->gateway->execute('ChangeLap', $input->data), 'changeLap');
    }
}
