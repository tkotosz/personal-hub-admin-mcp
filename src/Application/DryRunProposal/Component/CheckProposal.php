<?php

declare(strict_types=1);

namespace App\Application\DryRunProposal\Component;

use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

final readonly class CheckProposal
{
    public function __invoke(Input $input): Input|Problem
    {
        $data = $input->data;
        $service = $data['service'] ?? null;
        $kind = $data['kind'] ?? null;
        $change = $data['change'] ?? 'OBSERVED';
        if (!is_string($service) || preg_match('~^[a-z0-9-]{1,50}$~D', $service) !== 1) {
            return new Problem('invalid_input', 'service must be a service name: lowercase letters, digits and -.');
        }
        if (!is_string($kind) || !in_array($kind, MemoryFields::KINDS, true)) {
            return new Problem('invalid_input', 'kind must be one of ' . implode(', ', MemoryFields::KINDS) . '.');
        }
        if (!in_array($change, ['OBSERVED', 'DELETED'], true)) {
            return new Problem('invalid_input', 'change must be OBSERVED or DELETED.');
        }
        $fields = [
            'proposalId' => MemoryFields::text($data['proposalId'] ?? 'dry-run', 'proposalId', 200),
            'recordId' => MemoryFields::text($data['recordId'] ?? null, 'recordId', 200),
        ];
        foreach (['title' => MemoryFields::MAX_TITLE, 'evidence' => 4000] as $name => $max) {
            if (($data[$name] ?? null) !== null) {
                $fields[$name] = MemoryFields::text($data[$name], $name, $max);
            }
        }
        foreach (['happenedFrom', 'happenedTo'] as $name) {
            if (($data[$name] ?? null) !== null) {
                $fields[$name] = MemoryFields::moment($data[$name], $name);
            }
        }
        foreach (['properties', 'smallCopy'] as $name) {
            if (($data[$name] ?? null) !== null) {
                $fields[$name] = MemoryFields::properties($data[$name]);
            }
        }
        $aliases = MemoryFields::aliases($data['aliases'] ?? [], 'aliases');
        foreach ([...$fields, $aliases] as $checked) {
            if ($checked instanceof Problem) {
                return $checked;
            }
        }
        /** @var list<string> $aliases */
        $proposal = $fields;
        $recordId = $proposal['recordId'];
        unset($proposal['recordId']);
        $proposal += ['source' => ['service' => $service, 'recordId' => $recordId], 'change' => $change,
            'kind' => $kind];
        if ($aliases !== []) {
            $proposal['aliases'] = $aliases;
        }

        return new Input($proposal);
    }
}
