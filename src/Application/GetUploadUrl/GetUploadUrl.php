<?php

declare(strict_types=1);

namespace App\Application\GetUploadUrl;

use App\Application\GetUploadUrl\Component\CheckName;
use App\Application\GetUploadUrl\Component\MakeAddress;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An address that takes one file into the inbox, once. */
final readonly class GetUploadUrl
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get upload address')
            ->pipe(CheckName::class)
            ->pipe(MakeAddress::class);
    }
}
