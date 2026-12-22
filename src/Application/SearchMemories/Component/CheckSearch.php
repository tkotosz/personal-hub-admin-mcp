<?php

declare(strict_types=1);

namespace App\Application\SearchMemories\Component;

use App\Application\Shared\MemoryFields;
use App\Application\Shared\MemoryFilters;
use App\Application\Shared\Minds;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckSearch
{
    public const array MINDS = [Minds::OWNER, Minds::OWN, Minds::ALL];
    public const int MAX_WORDS = 500;

    public function __construct(private Minds $minds)
    {
    }

    public function __invoke(Input $input): Input|Problem
    {
        $data = $input->data;
        $words = MemoryFields::text($data['words'] ?? null, 'words', self::MAX_WORDS);
        if ($words instanceof Problem) {
            return $words;
        }
        $mind = $data['mind'] ?? Minds::ALL;
        if (!is_string($mind) || !in_array($mind, self::MINDS, true)) {
            return new Problem('invalid_input', 'mind must be one of ' . implode(', ', self::MINDS) . '.');
        }
        $deleted = $data['deleted'] ?? false;
        if (!is_bool($deleted)) {
            return new Problem('invalid_input', 'deleted must be true or false.');
        }
        $filters = MemoryFilters::kindAndTime($data);
        if ($filters instanceof Problem) {
            return $filters;
        }
        $page = MemoryFilters::page(['first' => $data['first'] ?? null]);

        return $page instanceof Problem
            ? $page
            : new Input([
                'words' => $words,
                'mind' => $this->minds->inBrain($mind),
                'deleted' => $deleted,
            ] + $filters + $page);
    }
}
