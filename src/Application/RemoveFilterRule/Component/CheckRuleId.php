<?php

declare(strict_types=1);

namespace App\Application\RemoveFilterRule\Component;

use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;

final readonly class CheckRuleId
{
    public function __invoke(Input $input): Input|Problem
    {
        $id = MemoryFields::text($input->data['id'] ?? null, 'id', 100);

        return $id instanceof Problem ? $id : new Input(['id' => $id]);
    }
}
