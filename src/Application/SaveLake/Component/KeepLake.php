<?php

declare(strict_types=1);

namespace App\Application\SaveLake\Component;

use App\Application\Shared\Lakes\LakeAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The lake as it is now, with the laps found, so that a wrong outline shows at once. */
final readonly class KeepLake
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        return LakeAnswer::changed($this->gateway->execute('SaveLake', $input->data), 'saveLake');
    }
}
