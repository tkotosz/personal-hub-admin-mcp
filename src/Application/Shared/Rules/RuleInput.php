<?php

declare(strict_types=1);

namespace App\Application\Shared\Rules;

use App\Domain\Problem;

/** What the rule tools are given. The automations service checks a document in full: this is what it can't know. */
final readonly class RuleInput
{
    public const int MAX_NAME = 200;

    /**
     * A rule's document: what starts it and its steps.
     *
     * @return array<mixed>|Problem
     */
    public static function document(mixed $value, string $name): array|Problem
    {
        return is_array($value) && is_array($value['trigger'] ?? null)
            && is_array($value['steps'] ?? null) && array_is_list($value['steps']) && $value['steps'] !== []
            ? $value
            : new Problem('invalid_input', "$name needs a trigger and a list of steps, at least one.");
    }

    /**
     * A document an agent may save: a rule runs by itself, so a step that deletes, publishes or sends
     * mail is the owner's to allow. In a choice of an `ask` step they do, each time they pick it.
     *
     * @return array<mixed>|Problem
     */
    public static function documentToSave(mixed $value, string $name): array|Problem
    {
        $document = self::document($value, $name);
        if ($document instanceof Problem) {
            return $document;
        }
        $steps = is_array($document['steps']) ? $document['steps'] : [];
        foreach ($steps as $index => $step) {
            if (is_array($step) && ($step['allowDestructive'] ?? false) !== false) {
                return new Problem('invalid_input', 'Step ' . ((int) $index + 1) . ' has allowDestructive: a step that '
                    . 'deletes, publishes or sends mail is allowed by the owner only. Give them the document to '
                    . 'save in Admin (/automations), or put the step in a choice of an ask step: the owner sees it '
                    . 'there each time, and picks it.');
            }
        }

        return $document;
    }

    /**
     * Values by name.
     *
     * @return array<mixed>|Problem
     */
    public static function map(mixed $value, string $name): array|Problem
    {
        return is_array($value) && ($value === [] || !array_is_list($value))
            ? $value
            : new Problem('invalid_input', "$name must be an object of names and values.");
    }

    public static function yesOrNo(mixed $value, string $name): bool|Problem
    {
        return is_bool($value) ? $value : new Problem('invalid_input', "$name must be true or false.");
    }
}
