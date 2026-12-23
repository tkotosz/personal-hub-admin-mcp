<?php

declare(strict_types=1);

namespace App\Application\Shared\Rules;

use App\Application\Shared\ServiceAnswer;
use App\Domain\Problem;
use App\Domain\Reply;

/** What the automations service answers about rules, checked. */
final readonly class RuleAnswer
{
    private const int MOST_PROBLEMS = 20;
    private const int MESSAGE_LENGTH = 300;

    public static function rules(): ServiceAnswer
    {
        return new ServiceAnswer('automations', 'Look at list_rules before trying again.', [
            'NOT_FOUND' => ['not_found', 'Find its current ID with list_rules.'],
        ]);
    }

    public static function runs(): ServiceAnswer
    {
        return new ServiceAnswer('automations', '', [
            'NOT_FOUND' => ['not_found', 'get_rule lists the latest runs of a rule; one is kept for 30 days.'],
        ]);
    }

    /**
     * The rule a change answers with. A document that is refused is refused with everything wrong in it,
     * each at its place, so that it is corrected in one go.
     *
     * @return array<mixed>|Problem
     */
    public static function saved(Reply|Problem $result, string $field): array|Problem
    {
        $payload = $result instanceof Reply ? $result->data[$field] ?? null : null;

        return self::wrongInDocument(is_array($payload) ? $payload['userErrors'] ?? null : null)
            ?? self::rules()->changed($result, $field, 'rule');
    }

    /** Everything wrong in a document; null when nothing is, or when it is something else that went wrong. */
    public static function wrongInDocument(mixed $errors, string $what = 'rule'): ?Problem
    {
        $places = [];
        foreach (is_array($errors) ? $errors : [] as $error) {
            $message = is_array($error) ? $error['message'] ?? null : null;
            if (!is_string($message) || ($error['code'] ?? null) === 'NOT_FOUND') {
                return null;
            }
            $path = array_filter(is_array($error['path'] ?? null) ? $error['path'] : [], is_string(...));
            $places[] = '- ' . ($path === [] ? '' : implode('.', $path) . ': ')
                . mb_substr($message, 0, self::MESSAGE_LENGTH, 'UTF-8');
        }
        if ($places === []) {
            return null;
        }
        $more = count($places) - self::MOST_PROBLEMS;

        return new Problem('invalid_input', "The $what is not valid, nothing was changed:\n"
            . implode("\n", array_slice($places, 0, self::MOST_PROBLEMS))
            . ($more > 0 ? "\nand $more more." : ''));
    }
}
