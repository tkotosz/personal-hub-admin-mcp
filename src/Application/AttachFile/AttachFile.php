<?php

declare(strict_types=1);

namespace App\Application\AttachFile;

use App\Application\AttachFile\Component\CheckAttachment;
use App\Application\AttachFile\Component\ReadFile;
use App\Application\AttachFile\Component\SaveAttachment;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** A file recorded on an item, a purchase or a memory. */
final readonly class AttachFile
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Attach file')
            ->pipe(CheckAttachment::class)
            ->pipe(ReadFile::class)
            ->pipe(SaveAttachment::class);
    }
}
