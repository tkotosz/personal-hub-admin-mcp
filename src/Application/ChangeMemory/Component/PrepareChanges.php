<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Component;

use App\Application\ChangeMemory\Data\Changes;
use App\Application\Shared\Additions;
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
        if (array_key_exists('appliesWhen', $data)) {
            $fields['appliesWhen'] = $data['appliesWhen'] === null ? null : MemoryFields::text(
                $data['appliesWhen'],
                'appliesWhen',
                MemoryFields::MAX_APPLIES_WHEN,
            );
        }
        foreach (['happenedFrom', 'happenedTo'] as $name) {
            if (array_key_exists($name, $data)) {
                // given as null, the moment is emptied
                $fields[$name] = $data[$name] === null ? null : MemoryFields::moment($data[$name], $name);
            }
        }
        if (array_key_exists('happenedIn', $data)) {
            $fields['happenedInId'] = $data['happenedIn'] === null ? null : MemoryFields::place($data['happenedIn']);
        }
        if (array_key_exists('properties', $data)) {
            $fields['properties'] = MemoryFields::properties($data['properties']);
        }
        $unlink = MemoryFields::links($data['unlink'] ?? [], 'unlink');
        $removeAliases = MemoryFields::aliases($data['removeAliases'] ?? [], 'removeAliases');
        $removeReferences = MemoryFields::texts(
            $data['removeReferences'] ?? [],
            'removeReferences',
            MemoryFields::MAX_ADDRESS,
        );
        $removeNotes = MemoryFields::noteIds($data['removeNotes'] ?? [], 'removeNotes');
        $changeNotes = MemoryFields::noteTexts($data['changeNotes'] ?? [], 'changeNotes');
        $addAliases = MemoryFields::aliases($data['addAliases'] ?? [], 'addAliases');
        $link = MemoryFields::links($data['link'] ?? [], 'link');
        $addReferences = MemoryFields::texts($data['addReferences'] ?? [], 'addReferences', MemoryFields::MAX_ADDRESS);
        foreach (
            [...$fields, $unlink, $removeAliases, $removeReferences, $removeNotes, $changeNotes, $addAliases, $link,
            $addReferences] as $checked
        ) {
            if ($checked instanceof Problem) {
                return $checked;
            }
        }
        /** @var list<array{memoryId: string, type: string}> $unlink */
        /** @var list<string> $removeAliases */
        /** @var list<string> $removeReferences */
        /** @var list<string> $removeNotes */
        /** @var list<array{noteId: string, text: string}> $changeNotes */
        /** @var list<string> $addAliases */
        /** @var list<array{memoryId: string, type: string}> $link */
        /** @var list<string> $addReferences */
        $changes = new Changes(
            $memory,
            $fields,
            $unlink,
            $removeAliases,
            $removeReferences,
            $removeNotes,
            $changeNotes,
            new Additions([], $addAliases, $link, $addReferences),
        );

        return $changes->none() ? new Problem('invalid_input', 'Give at least one change.') : $changes;
    }
}
