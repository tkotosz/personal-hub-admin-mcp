<?php

declare(strict_types=1);

namespace App\Application\ListRuleParts\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Rules\RuleAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** Every action by name, or the ones asked for with how to use them: all of it at once would be very long. */
final readonly class ReadParts
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListRuleParts', []);
        $catalog = $result instanceof Problem ? $result : $result->data['automationCatalog'] ?? null;
        if ($catalog instanceof Problem) {
            return $catalog;
        }
        if (!is_array($catalog) || !is_array($catalog['tools'] ?? null) || !is_array($catalog['events'] ?? null)) {
            return RuleAnswer::rules()->unavailable();
        }
        $actions = array_values(array_filter($catalog['tools'], is_array(...)));
        $service = $input->data['service'] ?? null;
        if ($service !== null) {
            $actions = array_values(array_filter(
                $actions,
                static fn(array $action): bool => ($action['service'] ?? null) === $service,
            ));
        }
        $wanted = $input->data['actions'] ?? null;

        return is_array($wanted) ? self::inFull($actions, $wanted) : new Reply([
            'events' => $catalog['events'],
            'actions' => array_map(self::brief(...), $actions),
        ]);
    }

    /**
     * @param list<array<mixed>> $actions
     * @param array<mixed> $wanted
     */
    private static function inFull(array $actions, array $wanted): Reply|Problem
    {
        $byName = array_column($actions, null, 'name');
        $found = [];
        foreach ($wanted as $name) {
            $action = is_string($name) ? $byName[$name] ?? null : null;
            if ($action === null) {
                return new Problem('not_found', 'There is no action ' . (is_string($name) ? $name : '')
                    . '. Without actions this lists all of them.');
            }
            $found[] = self::brief($action) + Fields::only($action, ['description', 'inputs']);
        }

        return new Reply(['events' => null, 'actions' => $found]);
    }

    /**
     * @param array<mixed> $action
     * @return array<string, mixed>
     */
    private static function brief(array $action): array
    {
        return Fields::only($action, ['name', 'service', 'writes'])
            + ['ownerOnly' => ($action['destructive'] ?? null) === true];
    }
}
