<?php

declare(strict_types=1);

namespace App\Application\AskOwner\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Questions\QuestionInput;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckQuestion
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'question' => InventoryInput::text(QuestionInput::MAX_QUESTION),
            'text' => InventoryInput::text(QuestionInput::MAX_TEXT),
            'link' => QuestionInput::link(...),
            'choices' => QuestionInput::choices(...),
            'expiresIn' => QuestionInput::duration(...),
            'urgency' => InventoryInput::oneOf(QuestionInput::URGENCIES),
            'key' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ], ['question', 'choices', 'key']);

        return $given instanceof Problem ? $given : new Input($given);
    }
}
