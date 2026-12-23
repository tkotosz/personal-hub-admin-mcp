<?php

declare(strict_types=1);

namespace App\Application\Shared\Questions;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Problem;

use function Safe\preg_match;

/** What a question for the owner is made of. The automations service checks the steps in full. */
final readonly class QuestionInput
{
    public const array STATUSES = ['OPEN', 'ANSWERED', 'EXPIRED', 'WITHDRAWN'];
    public const array URGENCIES = ['low', 'normal', 'high'];
    public const string DURATION_PATTERN = '^[1-9][0-9]{0,5}[mhd]$';
    public const string LINK_PATTERN = '^/([^/]|$)';
    public const int MAX_QUESTION = 200;
    public const int MAX_TEXT = 2000;
    public const int MAX_LABEL = 60;
    public const int MAX_CHOICES = 5;
    public const int MAX_STEPS = 10;
    public const int MAX_PAGE = 50;

    /**
     * The choices, each with a label and the steps it runs: none is an answer that is only kept.
     *
     * @return list<array{label: string, do: list<mixed>}>|Problem
     */
    public static function choices(mixed $value, string $name): array|Problem
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > self::MAX_CHOICES) {
            return new Problem('invalid_input', "$name must be a list of 1 to " . self::MAX_CHOICES . ' choices.');
        }
        $choices = [];
        foreach ($value as $index => $choice) {
            $place = 'Choice ' . ($index + 1);
            $label = is_array($choice)
                ? InventoryInput::text(self::MAX_LABEL)($choice['label'] ?? null, "$place: label")
                : new Problem('invalid_input', "$place needs a label.");
            if ($label instanceof Problem) {
                return $label;
            }
            $steps = $choice['do'] ?? [];
            if (!is_array($steps) || !array_is_list($steps) || count($steps) > self::MAX_STEPS) {
                return new Problem('invalid_input', "$place: do must be a list of at most " . self::MAX_STEPS
                    . ' steps.');
            }
            $choices[] = ['label' => $label, 'do' => $steps];
        }

        return $choices;
    }

    public static function duration(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::DURATION_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a length of time: 90m, 12h or 14d.");
    }

    public static function link(mixed $value, string $name): string|Problem
    {
        return is_string($value) && preg_match('~' . self::LINK_PATTERN . '~D', $value) === 1
            ? $value
            : new Problem('invalid_input', "$name must be a path in the Admin app, starting with /.");
    }
}
