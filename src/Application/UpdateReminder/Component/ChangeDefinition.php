<?php

declare(strict_types=1);

namespace App\Application\UpdateReminder\Component;

use App\Application\Shared\ReminderChange;
use App\Application\UpdateReminder\Data\WantedChanges;
use App\Domain\Gateway;
use App\Domain\Problem;

/**
 * The reminder's whole definition with the changes made in it. Saving replaces all of it, so everything
 * else it has (alert steps, context, link and what this server doesn't know) goes back as it was read.
 */
final readonly class ChangeDefinition
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(WantedChanges $wanted): ReminderChange|Problem
    {
        $answer = $this->gateway->execute('ReadReminder', ['id' => $wanted->id]);
        if ($answer instanceof Problem) {
            return $answer;
        }
        $reminder = $answer->data['automationReminder'] ?? null;
        if (!is_array($reminder)) {
            return new Problem('not_found', 'No such reminder. Find its current ID with get_agenda.');
        }
        $definition = $reminder['definition'] ?? null;
        if (!is_array($definition) || $definition === []) {
            return new Problem('unavailable', 'The reminder could not be read. Nothing was changed.');
        }
        $refusal = self::refusal($reminder, $wanted->occurrence);
        if ($refusal !== null) {
            return $refusal;
        }
        /** @var array<string, mixed> $definition */
        $changed = [...$definition, ...array_filter($wanted->fields, static fn (mixed $new): bool => $new !== null)];
        $takenOff = array_filter($wanted->fields, static fn (mixed $new): bool => $new === null);

        return ReminderChange::update($wanted->id, $wanted->occurrence, array_diff_key($changed, $takenOff));
    }

    /** @param array<array-key, mixed> $reminder */
    private static function refusal(array $reminder, string $occurrence): ?Problem
    {
        if (($reminder['source'] ?? null) !== 'owner') {
            return new Problem(
                'conflict',
                'Nothing was changed: an automation rule or a service keeps this reminder, so it is changed there.',
            );
        }
        if (($reminder['status'] ?? null) !== 'OPEN') {
            return new Problem(
                'conflict',
                'Nothing was changed: this reminder is completed or canceled. Set a new one with set_reminder.',
            );
        }
        if (($reminder['occurrence'] ?? null) !== $occurrence) {
            $day = is_string($reminder['date'] ?? null) ? $reminder['date'] : 'unknown';
            return new Problem(
                'conflict',
                "Nothing was changed: this is not the reminder's current occurrence, which is the one of $day. "
                    . 'Read get_agenda again and use that one.',
            );
        }

        return null;
    }
}
