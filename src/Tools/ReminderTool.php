<?php
declare(strict_types=1);

namespace App\Tools;

use App\Gateway;
use App\ToolError;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

abstract class ReminderTool
{
    public function __construct(protected readonly string $zone)
    {
        try {
            new DateTimeZone($zone);
        } catch (Throwable) {
            throw new \InvalidArgumentException('A valid IANA time zone is required.');
        }
    }

    protected function date(mixed $value, string $field): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
            || !checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
            throw new ToolError('invalid_input', "$field must be a valid YYYY-MM-DD date.");
        }
        return $value;
    }

    protected function requiredString(array $arguments, string $name): string
    {
        $value = $arguments[$name] ?? null;
        if (!is_string($value) || trim($value) === '') {
            throw new ToolError('invalid_input', "$name is required.");
        }
        return $value;
    }

    protected function reminderResult(Gateway $gateway, string $operation, array $variables, string $field): array
    {
        $data = $gateway->execute($operation, $variables);
        $payload = $data[$field] ?? null;
        if (!is_array($payload)) {
            throw new ToolError('unavailable', 'The reminder service did not return a result. Try again shortly.');
        }
        $errors = $payload['userErrors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            $code = is_string($errors[0]['code'] ?? null) ? $errors[0]['code'] : '';
            $kind = match ($code) {
                'NOT_FOUND' => 'not_found',
                'STALE_OCCURRENCE', 'CONFLICT' => 'conflict',
                default => 'invalid_input',
            };
            $message = match ($kind) {
                'not_found' => 'That reminder could not be found. Check the reminder ID in Admin.',
                'conflict' => 'The reminder changed since it was read. Fetch it again and use its current occurrence token.',
                default => 'The reminder request was refused. Check the supplied reminder details.',
            };
            throw new ToolError($kind, $message);
        }
        if (!is_array($payload['reminder'] ?? null)) {
            throw new ToolError('unavailable', 'The reminder service returned no reminder. Try again shortly.');
        }
        return ['reminder' => $payload['reminder']];
    }

    protected function instantWithOffset(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            throw new ToolError('invalid_input', 'until must be an ISO 8601 date-time with Z or an explicit offset.');
        }
        try {
            return (new DateTimeImmutable($value))->format(DATE_ATOM);
        } catch (Throwable) {
            throw new ToolError('invalid_input', 'until must be a valid ISO 8601 date-time with an explicit offset.');
        }
    }
}
