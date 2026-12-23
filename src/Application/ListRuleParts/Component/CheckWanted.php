<?php

declare(strict_types=1);

namespace App\Application\ListRuleParts\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckWanted
{
    public const int MAX_ACTIONS = 20;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'service' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'actions' => self::names(...),
        ]);

        return $given instanceof Problem ? $given : new Input($given);
    }

    /** @return list<string>|Problem */
    private static function names(mixed $value, string $name): array|Problem
    {
        $names = is_array($value) ? array_values(array_filter($value, is_string(...))) : [];

        return $names !== [] && $names === $value && count($names) <= self::MAX_ACTIONS
            ? $names
            : new Problem('invalid_input', "$name must be a list of 1 to " . self::MAX_ACTIONS . ' names.');
    }
}
