<?php

declare(strict_types=1);

namespace App\Application\SaveMedia\Component;

use App\Application\SaveMedia\Data\EntryToSave;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Media\MediaInput;
use App\Domain\Input;
use App\Domain\Problem;

/** With an ID what changes: a field left out stays, one given as null is cleared. Without one a whole new entry. */
final readonly class CheckEntry
{
    public function __invoke(Input $input): EntryToSave|Problem
    {
        $id = $input->data['id'] ?? null;
        if ($id === null) {
            return self::added($input->data);
        }
        $checked = InventoryInput::text(InventoryInput::MAX_TEXT)($id, 'id');

        return is_string($checked) ? self::changed($checked, $input->data) : $checked;
    }

    /** @param array<string, mixed> $data */
    private static function added(array $data): EntryToSave|Problem
    {
        $fields = InventoryInput::given($data, MediaInput::fields(), ['kind', 'status']);
        if ($fields instanceof Problem) {
            return $fields;
        }

        return array_intersect_key($fields, array_flip(MediaInput::TITLES)) === []
            ? new Problem('invalid_input', 'Give at least one title: ' . implode(', ', MediaInput::TITLES) . '.')
            : new EntryToSave(null, $fields);
    }

    /** @param array<string, mixed> $data */
    private static function changed(string $id, array $data): EntryToSave|Problem
    {
        $fields = InventoryInput::changes($data, MediaInput::fields());
        if ($fields instanceof Problem) {
            return $fields;
        }
        foreach (['kind', 'status'] as $name) {
            if (array_key_exists($name, $fields) && $fields[$name] === null) {
                return new Problem('invalid_input', "$name can't be cleared.");
            }
        }

        return $fields === []
            ? new Problem('invalid_input', 'Give at least one field to change.')
            : new EntryToSave($id, $fields);
    }
}
