<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveReminder
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(ReminderChange $change): Reply|Problem
    {
        $record = self::record($this->gateway->execute($change->operation, $change->variables), $change->field);
        if ($record instanceof Problem) {
            return $record;
        }
        $definition = $change->variables['definition'] ?? null;
        if (is_array($definition) && is_array($record['definition'] ?? null)) {
            foreach ($definition as $name => $value) {
                if (($record['definition'][$name] ?? null) !== $value) {
                    return new Problem(
                        'conflict',
                        'This key already names a different reminder. Check the agenda first.'
                    );
                }
            }
        }
        unset($record['definition']);
        return new Reply(['reminder' => $record]);
    }

    /**
     * The reminder an operation answers with, or the problem to give.
     *
     * @return array<string, mixed>|Problem
     */
    public static function record(Reply|Problem $result, string $field): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $payload = $result->data[$field] ?? null;
        if (!is_array($payload) || !is_array($payload['userErrors'] ?? null)) {
            return self::uncertain();
        }
        if ($payload['userErrors'] !== []) {
            return self::refusal($payload['userErrors'][0] ?? null);
        }
        $record = $payload['reminder'] ?? null;
        if (!is_array($record)) {
            return self::uncertain();
        }
        /** @var array<string, mixed> $record */
        return $record;
    }

    private static function refusal(mixed $error): Problem
    {
        if (!is_array($error)) {
            return self::uncertain();
        }
        $code = $error['code'] ?? null;
        if ($code === 'NOT_FOUND') {
            return new Problem('not_found', 'That reminder could not be found. Check the reminder ID in Admin.');
        }
        if (
            in_array($code, ['CONFLICT', 'STALE_OCCURRENCE'], true)
            || ($code === 'INVALID_REMINDER' && is_array($error['path'] ?? null)
                && ($error['path'][0] ?? null) === 'occurrence')
        ) {
            return new Problem(
                'conflict',
                'The reminder changed since it was read. Fetch it again and use its current occurrence token.'
            );
        }
        return new Problem('invalid_input', 'The reminder request was refused. Check the supplied reminder details.');
    }

    private static function uncertain(): Problem
    {
        return new Problem('uncertain', 'Verify the reminder in Admin before retrying.');
    }
}
