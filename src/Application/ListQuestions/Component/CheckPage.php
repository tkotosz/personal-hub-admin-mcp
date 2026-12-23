<?php

declare(strict_types=1);

namespace App\Application\ListQuestions\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Questions\QuestionInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckPage
{
    public const int USUAL_PAGE = 20;

    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'status' => InventoryInput::oneOf(QuestionInput::STATUSES),
            'first' => InventoryInput::between(1, QuestionInput::MAX_PAGE),
            'after' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);

        return $given instanceof Problem ? $given : new Input($given + ['first' => self::USUAL_PAGE]);
    }
}
