<?php

declare(strict_types=1);

namespace App\Application\SharePage;

use App\Application\SharePage\Component\CheckPage;
use App\Application\SharePage\Component\PublishPage;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** An HTML file as a public page, behind a new link or an earlier page's. */
final readonly class SharePage
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Share page')
            ->pipe(CheckPage::class)
            ->pipe(PublishPage::class);
    }
}
