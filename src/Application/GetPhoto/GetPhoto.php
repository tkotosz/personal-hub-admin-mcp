<?php

declare(strict_types=1);

namespace App\Application\GetPhoto;

use App\Application\GetPhoto\Component\CheckPhotoId;
use App\Application\GetPhoto\Component\ReadPhoto;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** One photo in full, with a small picture of it. */
final readonly class GetPhoto
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get photo')
            ->pipe(CheckPhotoId::class)
            ->pipe(ReadPhoto::class);
    }
}
