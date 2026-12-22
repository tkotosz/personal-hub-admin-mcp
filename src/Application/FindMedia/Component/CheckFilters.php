<?php

declare(strict_types=1);

namespace App\Application\FindMedia\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Media\MediaInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckFilters
{
    /** What the service calls a filter, where the tool has a plainer name. */
    private const array NAMES = ['words' => 'text', 'minRating' => 'minOutOfTen'];

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'words' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'kinds' => MediaInput::someOf(MediaInput::KINDS),
            'statuses' => MediaInput::someOf(MediaInput::STATUSES),
            'minRating' => InventoryInput::between(1, 10),
            'finishedFrom' => InventoryInput::day(...),
            'order' => InventoryInput::oneOf(MediaInput::ORDERS),
            'first' => InventoryInput::between(1, MediaInput::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);
        if ($given instanceof Problem) {
            return $given;
        }
        $variables = [];
        foreach ($given as $name => $value) {
            $variables[self::NAMES[$name] ?? $name] = $value;
        }

        return new Input($variables + ['first' => 20, 'order' => 'ADDED']);
    }
}
