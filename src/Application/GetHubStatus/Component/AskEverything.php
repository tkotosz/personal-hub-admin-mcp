<?php

declare(strict_types=1);

namespace App\Application\GetHubStatus\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/**
 * Four services answer for the hub. One that doesn't is named, and the others are given all the same:
 * the time to ask is when something is wrong.
 */
final readonly class AskEverything
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $parts = [
            'services' => self::services($this->answer('GetHubStatus', 'serviceStates')),
            'connections' => self::connections($this->answer('HubConnections', 'connectionsStatus')),
            'sources' => self::sources($this->answer('HubSources', 'syncSources')),
            'failedRuns' => $this->failedRuns(),
        ];
        $notKnown = array_keys(array_filter($parts, is_null(...)));

        return count($notKnown) === count($parts)
            ? new Problem('unavailable', 'Nothing in the hub answered. Try again shortly, or look at Admin (/journal).')
            : new Reply($parts + ['notKnown' => $notKnown]);
    }

    /** @return array<mixed>|null */
    private function answer(string $operation, string $field): ?array
    {
        $result = $this->gateway->execute($operation, []);
        $answer = $result instanceof Reply ? $result->data[$field] ?? null : null;

        return is_array($answer) ? $answer : null;
    }

    /**
     * @param array<mixed>|null $states
     * @return array<string, mixed>|null
     */
    private static function services(?array $states): ?array
    {
        if ($states === null) {
            return null;
        }
        $services = self::rows($states['services'] ?? null);
        $unwell = array_filter($services, static fn(array $service): bool => ($service['health'] ?? null) !== 'OK');

        return [
            'checkedAt' => $states['checkedAt'] ?? null,
            'running' => count($services),
            'notWell' => array_map(static fn(array $service): array => Fields::only(
                $service,
                ['service', 'health', 'since'],
            ) + ['problems' => array_map(
                static fn(array $problem): array => Fields::only($problem, ['title', 'detail', 'health', 'since']),
                self::rows($service['problems'] ?? null),
            )], array_values($unwell)),
        ];
    }

    /**
     * @param array<mixed>|null $status
     * @return array<string, mixed>|null
     */
    private static function connections(?array $status): ?array
    {
        if ($status === null) {
            return null;
        }
        $missing = [];
        foreach (self::rows($status['providers'] ?? null) as $provider) {
            foreach (self::rows($provider['needs'] ?? null) as $need) {
                if (($need['credentialId'] ?? null) === null) {
                    $missing[] = ['provider' => $provider['key'] ?? null, 'service' => $need['service'] ?? null];
                }
            }
        }

        return [
            'connections' => array_map(static fn(array $connection): array => Fields::only(
                $connection,
                ['provider', 'name', 'status', 'expiresAt', 'lastError'],
            ) + ['grants' => array_map(
                static fn(array $grant): array => Fields::only($grant, ['service', 'missingScopes']),
                self::rows($connection['grants'] ?? null),
            )], self::rows($status['credentials'] ?? null)),
            'notGranted' => $missing,
            'problems' => is_array($status['problems'] ?? null) ? $status['problems'] : [],
        ];
    }

    /**
     * @param array<mixed>|null $page
     * @return list<array<string, mixed>>|null
     */
    private static function sources(?array $page): ?array
    {
        return $page === null ? null : array_map(static function (array $source): array {
            $status = is_array($source['status'] ?? null) ? $source['status'] : [];
            $failing = ($status['failingSince'] ?? null) !== null;
            $problem = $failing && is_array($status['lastProblem'] ?? null) ? $status['lastProblem'] : [];

            return Fields::only($source, ['name', 'kind', 'enabled', 'givesExports', 'newestItemAt'])
                + Fields::only($status, ['lastSuccessAt', 'failingSince'])
                + ['problem' => $problem['message'] ?? null, 'whatToDo' => $problem['whatToDo'] ?? null];
        }, self::rows($page['nodes'] ?? null));
    }

    /** @return list<array<string, mixed>>|null the latest runs that went wrong, in the days runs are kept */
    private function failedRuns(): ?array
    {
        $result = $this->gateway->execute('HubFailedRuns', []);
        if ($result instanceof Problem) {
            return null;
        }
        $runs = [];
        foreach (['failed', 'timedOut', 'uncertain'] as $list) {
            $runs = [...$runs, ...RuleRows::runs($result->data[$list] ?? null)];
        }
        usort($runs, static fn(array $a, array $b): int => $b['startedAt'] <=> $a['startedAt']);

        return $runs;
    }

    /** @return list<array<mixed>> */
    private static function rows(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }
}
