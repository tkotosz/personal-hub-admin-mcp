<?php

declare(strict_types=1);

namespace App\Application\FindPhotos\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Photos\PhotoInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The filters given and the page asked for. */
final readonly class CheckFilters
{
    public function __invoke(Input $input): Input|Problem
    {
        $filter = InventoryInput::given($input->data, [
            'from' => PhotoInput::moment(...),
            'to' => PhotoInput::moment(...),
            'near' => PhotoInput::near(...),
            'person' => InventoryInput::text(PhotoInput::MAX_TEXT),
            'text' => InventoryInput::text(PhotoInput::MAX_TEXT),
            'kind' => InventoryInput::oneOf(PhotoInput::KINDS),
        ]);
        if ($filter instanceof Problem) {
            return $filter;
        }
        $page = InventoryInput::given($input->data, [
            'first' => InventoryInput::between(1, PhotoInput::MAX_PAGE),
            'after' => InventoryInput::text(PhotoInput::MAX_TEXT),
        ]);

        return $page instanceof Problem
            ? $page
            : new Input(['filter' => $filter === [] ? null : $filter, ...$page + ['first' => 20, 'after' => null]]);
    }
}
