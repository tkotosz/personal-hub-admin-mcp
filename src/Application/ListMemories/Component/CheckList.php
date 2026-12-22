<?php

declare(strict_types=1);

namespace App\Application\ListMemories\Component;

use App\Application\Shared\MemoryFilters;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckList
{
    public function __invoke(Input $input): Input|Problem
    {
        $filters = MemoryFilters::kindAndTime($input->data);
        if ($filters instanceof Problem) {
            return $filters;
        }
        if (!isset($filters['kind'])) {
            return new Problem('invalid_input', 'Give the kind to list: ' . implode(', ', MemoryFilters::KINDS) . '.');
        }
        $page = MemoryFilters::page($input->data);

        return $page instanceof Problem ? $page : new Input($filters + $page);
    }
}
