<?php

declare(strict_types=1);

namespace App\Application\SaveMedia\Component;

use App\Application\SaveMedia\Data\EntryToSave;
use App\Application\Shared\Media\MediaAnswer;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveEntry
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(EntryToSave $toSave): Reply|Problem
    {
        [$operation, $field, $input] = $toSave->id === null
            ? ['SaveMedia', 'createMediaEntry', $toSave->fields]
            : ['ChangeMedia', 'updateMediaEntry', ['id' => $toSave->id] + $toSave->fields];
        $entry = MediaAnswer::media()->changed(
            $this->gateway->execute($operation, ['input' => $input]),
            $field,
            'entry',
        );

        return $entry instanceof Problem ? $entry : new Reply(['entry' => MediaAnswer::entry($entry)]);
    }
}
