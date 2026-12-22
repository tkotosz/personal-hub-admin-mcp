<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Component;

use App\Application\CreateMemory\Data\NewMemory;
use App\Application\Shared\Additions;
use App\Application\Shared\MemoryFields;
use App\Application\Shared\Minds;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\WebPage;

final readonly class PrepareMemory
{
    public const array MINDS = [Minds::OWNER, Minds::OWN];

    public function __construct(private Minds $minds)
    {
    }

    public function __invoke(Input $input): NewMemory|Problem
    {
        $data = $input->data;
        $kind = $data['kind'] ?? null;
        $mind = $data['mind'] ?? Minds::OWNER;
        if (!is_string($kind) || !in_array($kind, MemoryFields::KINDS_TO_MAKE, true)) {
            return new Problem('invalid_input', 'kind must be one of '
                . implode(', ', MemoryFields::KINDS_TO_MAKE) . '.');
        }
        if (!is_string($mind) || !in_array($mind, self::MINDS, true)) {
            return new Problem('invalid_input', 'mind must be ' . implode(' or ', self::MINDS) . '.');
        }
        $fields = [
            'title' => MemoryFields::text($data['title'] ?? null, 'title', MemoryFields::MAX_TITLE),
            'origin' => MemoryFields::text($data['origin'] ?? null, 'origin', MemoryFields::MAX_ORIGIN),
        ];
        if (isset($data['appliesWhen'])) {
            $fields['appliesWhen'] = MemoryFields::text(
                $data['appliesWhen'],
                'appliesWhen',
                MemoryFields::MAX_APPLIES_WHEN,
            );
        }
        foreach (['happenedFrom', 'happenedTo'] as $name) {
            if (isset($data[$name])) {
                $fields[$name] = MemoryFields::moment($data[$name], $name);
            }
        }
        if (isset($data['happenedIn'])) {
            $fields['happenedInId'] = MemoryFields::place($data['happenedIn']);
        }
        if (isset($data['properties'])) {
            $fields['properties'] = MemoryFields::properties($data['properties']);
        }
        $aliases = MemoryFields::aliases($data['aliases'] ?? [], 'aliases');
        $links = MemoryFields::links($data['linkTo'] ?? [], 'linkTo');
        $notes = MemoryFields::texts($data['notes'] ?? [], 'notes', MemoryFields::MAX_NOTE);
        $references = MemoryFields::texts($data['references'] ?? [], 'references', MemoryFields::MAX_ADDRESS);
        foreach ([...$fields, $aliases, $links, $notes, $references] as $checked) {
            if ($checked instanceof Problem) {
                return $checked;
            }
        }
        /** @var list<string> $aliases */
        /** @var list<array{memoryId: string, type: string}> $links */
        /** @var list<string> $notes */
        /** @var list<string> $references */

        if ($kind === 'BOOKMARK') {
            $page = count($references) === 1 ? WebPage::at($references[0]) : null;
            if ($page === null) {
                return new Problem('invalid_input', 'A BOOKMARK needs its page in references: one web address '
                    . '(https://…).');
            }
            $references = [$page->address];
            $fields['properties'] = ['site' => $page->site] + (array)($fields['properties'] ?? []);
        }

        return new NewMemory(
            ['mind' => $this->minds->inBrain($mind), 'kind' => $kind] + $fields,
            new Additions($notes, $aliases, $links, $references),
        );
    }
}
