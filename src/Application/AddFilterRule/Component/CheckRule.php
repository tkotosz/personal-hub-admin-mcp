<?php

declare(strict_types=1);

namespace App\Application\AddFilterRule\Component;

use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;

use function Safe\preg_match;

final readonly class CheckRule
{
    public function __invoke(Input $input): Input|Problem
    {
        $data = $input->data;
        $service = $data['service'] ?? null;
        $kind = $data['kind'] ?? null;
        if (!is_string($service) || preg_match('~^[a-z0-9-]{1,50}$~D', $service) !== 1) {
            return new Problem('invalid_input', 'service must be a service name: lowercase letters, digits and -.');
        }
        if (!is_string($kind) || !in_array($kind, MemoryFields::KINDS, true)) {
            return new Problem('invalid_input', 'kind must be one of ' . implode(', ', MemoryFields::KINDS) . '.');
        }
        if (!is_bool($data['keep'] ?? null)) {
            return new Problem('invalid_input', 'keep must be true (keep what the rule covers) or false (forget it).');
        }
        $rule = ['service' => $service, 'kind' => $kind, 'keep' => $data['keep']];
        $fields = ['reason' => MemoryFields::text($data['reason'] ?? null, 'reason', 200)];
        foreach (['sender', 'subject'] as $name) {
            if (($data[$name] ?? null) !== null) {
                $fields[$name] = MemoryFields::text($data[$name], $name, 200);
            }
        }
        foreach ($fields as $name => $value) {
            if ($value instanceof Problem) {
                return $value;
            }
            $rule[$name] = $value;
        }

        return new Input($rule);
    }
}
