<?php

declare(strict_types=1);

namespace App\Application\FindItems\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The filters given and the page asked for. */
final readonly class CheckFilters
{
    public function __invoke(Input $input): Input|Problem
    {
        $filter = InventoryInput::given($input->data, [
            'words' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'categoryId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'location' => InventoryInput::text(InventoryInput::MAX_SHORT_TEXT),
            'status' => InventoryInput::oneOf(InventoryInput::STATUS_FILTERS),
        ]);
        if ($filter instanceof Problem) {
            return $filter;
        }
        $page = InventoryInput::given($input->data, [
            'first' => InventoryInput::between(1, InventoryInput::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);
        if ($page instanceof Problem) {
            return $page;
        }
        if (isset($filter['words'])) {
            $filter['query'] = $filter['words'];
            unset($filter['words']);
        }

        return new Input([
            'filter' => $filter + ['status' => 'IN_USE'],
            ...$page + ['first' => 20, 'after' => null],
        ]);
    }
}
