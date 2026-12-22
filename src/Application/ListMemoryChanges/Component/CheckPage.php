<?php

declare(strict_types=1);

namespace App\Application\ListMemoryChanges\Component;

use App\Application\Shared\MemoryFilters;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckPage
{
    public function __invoke(Input $input): Input|Problem
    {
        $page = MemoryFilters::page($input->data);

        return $page instanceof Problem ? $page : new Input($page);
    }
}
