<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Component;

use App\Application\ChangeMemory\Data\Changes;
use App\Application\Shared\MemoryFields;
use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class PrepareChanges
{
    public function __invoke(Input $input): Changes|Problem
    {
        $data = $input->data;
        $memory = BrainMemoryId::fromAnyMind($data['memoryId'] ?? null);
        if ($memory instanceof Problem) {
            return $memory;
        }
        $fields = [];
        if (array_key_exists('title', $data)) {
            $fields['title'] = MemoryFields::text($data['title'], 'title', MemoryFields::MAX_TITLE);
        }
        foreach (['happenedFrom', 'happenedTo'] as $name) {
            if (array_key_exists($name, $data)) {
                // given as null, the moment is emptied
                $fields[$name] = $data[$name] === null ? null : MemoryFields::moment($data[$name], $name);
            }
        }
        if (array_key_exists('properties', $data)) {
            $fields['properties'] = MemoryFields::properties($data['properties']);
        }
        $add = MemoryFields::aliases($data['addAliases'] ?? [], 'addAliases');
        $remove = MemoryFields::aliases($data['removeAliases'] ?? [], 'removeAliases');
        $link = MemoryFields::links($data['link'] ?? [], 'link');
        $unlink = MemoryFields::links($data['unlink'] ?? [], 'unlink');
        foreach ([...$fields, $add, $remove, $link, $unlink] as $checked) {
            if ($checked instanceof Problem) {
                return $checked;
            }
        }
        /** @var list<string> $add */
        /** @var list<string> $remove */
        /** @var list<array{memoryId: string, type: string}> $link */
        /** @var list<array{memoryId: string, type: string}> $unlink */
        if ($fields === [] && $add === [] && $remove === [] && $link === [] && $unlink === []) {
            return new Problem('invalid_input', 'Give at least one change.');
        }

        return new Changes($memory, $fields, $add, $remove, $link, $unlink);
    }
}
