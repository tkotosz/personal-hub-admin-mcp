<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetHubStatus\GetHubStatus;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetHubStatusContext implements Context
{
    private const array PARTS = [
        'services' => 'GetHubStatus', 'connections' => 'HubConnections', 'sources' => 'HubSources',
        'failedRuns' => 'HubFailedRuns',
    ];
    private const array PROBLEM = [
        'title' => 'Boat sync fails', 'detail' => 'No answer since noon.', 'health' => 'FAILING',
        'since' => '2026-12-21T12:00:00.000Z',
    ];
    private const array CONNECTION = [
        'provider' => 'harbor', 'name' => 'Harbor account', 'status' => 'EXPIRED',
        'expiresAt' => '2026-12-20T00:00:00.000Z', 'lastError' => 'Sign in again.',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('in the hub one of 3 services is failing, a connection expired, a source fails and rules failed')]
    public function isUnwell(): void
    {
        $well = ['health' => 'OK', 'since' => null, 'problems' => []];
        $this->answers('GetHubStatus', ['serviceStates' => [
            'checkedAt' => '2026-12-22T08:00:00.000Z',
            'services' => [
                ['service' => 'files'] + $well,
                [
                    'service' => 'boats', 'health' => 'FAILING', 'since' => '2026-12-21T12:00:00.000Z',
                    'problems' => [self::PROBLEM],
                ],
                ['service' => 'media'] + $well,
            ],
        ]]);
        $this->answers('HubConnections', ['connectionsStatus' => [
            'providers' => [['key' => 'harbor', 'needs' => [
                ['service' => 'boats', 'credentialId' => 'c-1'], ['service' => 'agenda', 'credentialId' => null],
            ]]],
            'credentials' => [
                ['id' => 'c-1'] + self::CONNECTION + ['grants' => [['service' => 'boats', 'missingScopes' => []]]],
            ],
            'problems' => [],
        ]]);
        $this->hasSources([
            self::source('ferry-news', '2026-12-21T12:00:00.000Z'), self::source('harbor-news', null),
        ]);
        $this->answers('HubFailedRuns', [
            'failed' => ['nodes' => [RulesContext::RUN]],
            'timedOut' => ['nodes' => []],
            'uncertain' => ['nodes' => [
                ['id' => 'run-2', 'status' => 'UNCERTAIN', 'startedAt' => '2026-12-21T09:00:00.000Z']
                    + RulesContext::RUN,
            ]],
        ]);
    }

    #[Given('in the hub a source works again after a problem')]
    public function hasRecoveredSource(): void
    {
        $this->hasSources([self::source('ferry-news', null)]);
    }

    #[Given('the hub gives no answer about its :part')]
    public function doesNotAnswer(string $part): void
    {
        $this->gateway->answers[self::PARTS[$part]] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[When('the owner asks how the hub is')]
    public function asks(): void
    {
        $this->run([]);
    }

    #[Then('the failing service is named with its problem, one of 3')]
    public function namesService(): void
    {
        Assert::eq($this->part('services'), [
            'checkedAt' => '2026-12-22T08:00:00.000Z',
            'running' => 3,
            'notWell' => [[
                'service' => 'boats', 'health' => 'FAILING', 'since' => '2026-12-21T12:00:00.000Z',
                'problems' => [self::PROBLEM],
            ]],
        ]);
    }

    #[Then('the expired connection is listed, and the service that has none')]
    public function listsConnection(): void
    {
        Assert::eq($this->part('connections'), [
            'connections' => [self::CONNECTION + ['grants' => [['service' => 'boats', 'missingScopes' => []]]]],
            'notGranted' => [['provider' => 'harbor', 'service' => 'agenda']],
            'problems' => [],
        ]);
    }

    #[Then('the failing source is listed with what to do, and the other without a problem')]
    public function listsSources(): void
    {
        Assert::eq($this->part('sources'), [
            self::shownSource('ferry-news', '2026-12-21T12:00:00.000Z', 'No answer.', 'Look at its address.'),
            self::shownSource('harbor-news', null, null, null),
        ]);
    }

    #[Then('the source is listed without its old problem')]
    public function listsRecovered(): void
    {
        Assert::eq($this->part('sources'), [self::shownSource('ferry-news', null, null, null)]);
    }

    #[Then('the runs that went wrong are listed, the latest first')]
    public function listsRuns(): void
    {
        $runs = $this->part('failedRuns');
        Assert::isArray($runs);
        Assert::same(array_column($runs, 'id'), ['run-2', 'run-1']);
        Assert::same(array_column($runs, 'adminPath'), ['/automations?run=run-2', '/automations?run=run-1']);
    }

    #[Then('nothing is said to be not known')]
    public function allKnown(): void
    {
        Assert::same($this->part('notKnown'), []);
    }

    #[Then('only the :part are said to be not known')]
    public function notKnown(string $part): void
    {
        Assert::same($this->part('notKnown'), [$part]);
        Assert::null($this->part($part));
    }

    private function part(string $name): mixed
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value->data[$name];
    }

    /** @param array<string, mixed> $data */
    private function answers(string $operation, array $data): void
    {
        $this->gateway->answers[$operation] = new Reply($data);
    }

    /** @param list<array<string, mixed>> $sources */
    private function hasSources(array $sources): void
    {
        $this->answers('HubSources', ['syncSources' => ['nodes' => $sources]]);
    }

    /** @return array<string, mixed> */
    private static function source(string $name, ?string $failingSince): array
    {
        return [
            'name' => $name, 'kind' => 'RSS', 'enabled' => true, 'givesExports' => false, 'newestItemAt' => null,
            'status' => [
                'lastSuccessAt' => '2026-12-21T11:00:00.000Z', 'failingSince' => $failingSince,
                'lastProblem' => ['message' => 'No answer.', 'whatToDo' => 'Look at its address.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function shownSource(string $name, ?string $failingSince, ?string $problem, ?string $toDo): array
    {
        return [
            'name' => $name, 'kind' => 'RSS', 'enabled' => true, 'givesExports' => false, 'newestItemAt' => null,
            'lastSuccessAt' => '2026-12-21T11:00:00.000Z', 'failingSince' => $failingSince, 'problem' => $problem,
            'whatToDo' => $toDo,
        ];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetHubStatus::class, new Input($input));
    }
}
