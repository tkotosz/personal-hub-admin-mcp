<?php

declare(strict_types=1);

namespace App\Application\AddItemNote\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The item, and either the text of a note or a web page with its title. */
final readonly class CheckNote
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'itemId' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'text' => InventoryInput::text(InventoryInput::MAX_NOTE),
            'url' => InventoryInput::webAddress(...),
            'title' => InventoryInput::text(InventoryInput::MAX_LINK_TITLE),
        ], ['itemId']);
        if ($given instanceof Problem) {
            return $given;
        }
        $page = [isset($given['url']), isset($given['title'])];

        return $page === (isset($given['text']) ? [false, false] : [true, true])
            ? new Input(['input' => $given])
            : new Problem('invalid_input', 'Give either text, or url with its title.');
    }
}
