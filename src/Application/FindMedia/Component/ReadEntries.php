<?php

declare(strict_types=1);

namespace App\Application\FindMedia\Component;

use App\Application\Shared\Media\MediaAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class ReadEntries
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $page = MediaAnswer::media()->page($this->gateway->execute('FindMedia', $input->data), 'mediaEntries');

        return $page instanceof Problem ? $page : new Reply([
            'entries' => array_map(MediaAnswer::entry(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
