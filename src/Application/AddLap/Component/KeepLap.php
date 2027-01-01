<?php

declare(strict_types=1);

namespace App\Application\AddLap\Component;

use App\Application\Shared\Lakes\LakeAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The lake with the lap in it. */
final readonly class KeepLap
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        return LakeAnswer::changed($this->gateway->execute('AddLap', $input->data), 'addLap');
    }
}
