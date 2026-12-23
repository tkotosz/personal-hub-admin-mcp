<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

final readonly class RulesContext implements Context
{
    public const array RULE = [
        'id' => 'rule-1', 'name' => 'Tell me about new ferries', 'enabled' => true, 'pausedReason' => null,
        'triggerKind' => 'EVENT', 'triggerEvent' => 'sync.item.received', 'nextStart' => null,
        'scheduleWarning' => null, 'updatedAt' => '2026-12-20T10:00:00.000Z',
    ];
    public const array RUN = [
        'id' => 'run-1', 'ruleId' => 'rule-1', 'ruleName' => 'Tell me about new ferries', 'status' => 'FAILED',
        'startedAt' => '2026-12-21T08:00:00.000Z', 'finishedAt' => '2026-12-21T08:00:02.000Z',
        'error' => 'The library is closed.',
    ];
    public const array DOCUMENT = [
        'trigger' => ['event' => 'sync.item.received'],
        'steps' => [['notify' => ['title' => '{{ trigger.data.title }}']]],
    ];
    public const array ACTIONS = [
        [
            'name' => 'mail_send', 'service' => 'mail', 'description' => 'Sends a mail.', 'writes' => true,
            'destructive' => true, 'inputs' => [['name' => 'to', 'type' => 'String!', 'required' => true]],
        ],
        [
            'name' => 'mail_find', 'service' => 'mail', 'description' => 'Finds mails.', 'writes' => false,
            'destructive' => false, 'inputs' => [],
        ],
        [
            'name' => 'media_add', 'service' => 'media', 'description' => 'Adds an entry.', 'writes' => true,
            'destructive' => false, 'inputs' => [['name' => 'title', 'type' => 'String!', 'required' => true]],
        ],
    ];

    public function __construct(private InMemoryGateway $gateway, private LastResult $last)
    {
    }

    #[Given('the automations service has the rule :name, and more of them')]
    public function hasRule(string $name): void
    {
        $rule = ['name' => $name] + self::RULE;
        $this->gateway->answers['ListRules'] = new Reply(['automationRules' => [
            'nodes' => [$rule], 'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'], 'totalCount' => 7,
        ]]);
        $this->gateway->answers['GetRule'] = new Reply(['automationRule' => $rule + [
            'notifyOnFailure' => true, 'document' => self::DOCUMENT, 'runs' => ['nodes' => [self::RUN]],
        ]]);
    }

    #[Given('the automations service has the run :run, which failed at its second step')]
    public function hasRun(string $run): void
    {
        $step = ['inputs' => [], 'error' => null, 'attempts' => 1, 'startedAt' => null, 'finishedAt' => null];
        $this->gateway->answers['GetRuleRun'] = new Reply(['automationRun' => ['id' => $run] + self::RUN + [
            'resumeAt' => null, 'waitingFor' => null, 'trigger' => ['type' => 'sync.item.received'],
            'steps' => [
                ['stepId' => 'check', 'kind' => 'check', 'status' => 'SUCCEEDED', 'result' => true] + $step,
                [
                    'stepId' => 'add', 'kind' => 'call', 'status' => 'FAILED', 'result' => null,
                    'error' => 'The library is closed.', 'attempts' => 3,
                ] + $step,
            ],
        ]]);
    }

    #[Given('the automations service no longer has the run')]
    public function hasNoRun(): void
    {
        $this->gateway->answers['GetRuleRun'] = new Reply(['automationRun' => null]);
    }

    #[Given('the automations service has 3 actions of 2 services')]
    public function hasActions(): void
    {
        $this->gateway->answers['ListRuleParts'] = new Reply(['automationCatalog' => [
            'tools' => self::ACTIONS, 'events' => ['sync.item.received', 'files.*.created'],
        ]]);
    }

    #[Given('the automations service tries a rule')]
    public function triesRules(): void
    {
        $this->gateway->answers['TryRule'] = new Reply(['dryRunAutomationRule' => [
            'times' => [],
            'decisions' => [
                ['id' => 'step-1', 'status' => 'WOULD_RUN', 'arguments' => ['title' => 'New ferry'], 'missing' => []],
            ],
            'userErrors' => [],
        ]]);
    }

    #[Given('the automations service saves rules')]
    public function savesRules(): void
    {
        $this->answersChanges(['rule' => self::RULE, 'userErrors' => []]);
    }

    #[Given('the automations service finds 2 things wrong in the rule')]
    public function findsProblems(): void
    {
        $errors = [
            ['path' => ['document', 'steps', '0'], 'code' => 'INVALID', 'message' => 'There is no action media_burn.'],
            ['path' => ['document', 'trigger'], 'code' => 'INVALID', 'message' => 'Nothing sends this event.'],
        ];
        $this->answersChanges(['rule' => null, 'userErrors' => $errors]);
        $this->gateway->answers['TryRule'] = new Reply(['dryRunAutomationRule' => [
            'times' => [], 'decisions' => [], 'userErrors' => $errors,
        ]]);
    }

    #[Given('the automations service knows no such rule')]
    public function knowsNoRule(): void
    {
        $this->gateway->answers['GetRule'] = new Reply(['automationRule' => null]);
        $this->answersChanges(['rule' => null, 'userErrors' => [
            ['path' => ['id'], 'code' => 'NOT_FOUND', 'message' => 'There is no such rule.'],
        ]]);
    }

    #[Given('the automations service does not confirm it')]
    public function doesNotConfirm(): void
    {
        $this->answersChanges(['rule' => null, 'userErrors' => []]);
    }

    #[Given('the automations service is down')]
    public function isDown(): void
    {
        foreach (['ListRules', 'ListRuleParts', 'TryRule'] as $operation) {
            $this->gateway->answers[$operation] = new Problem('unavailable', 'Hub could not complete this read.');
        }
    }

    #[Given('the automations service gives another answer')]
    public function givesAnother(): void
    {
        $this->gateway->answers['ListRules'] = new Reply(['automationRules' => null]);
        $this->gateway->answers['ListRuleParts'] = new Reply(['automationCatalog' => null]);
        $this->gateway->answers['TryRule'] = new Reply(['dryRunAutomationRule' => null]);
    }

    #[Then('the automations service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the rule is shown with where to see it')]
    public function shown(): void
    {
        Assert::eq(
            $this->last->value,
            new Reply(['rule' => self::RULE + ['adminPath' => '/automations?rule=rule-1']]),
        );
    }

    #[Then('it is refused as :kind, naming both places')]
    public function namesBoth(string $kind): void
    {
        Assert::eq($this->last->value, new Problem($kind, "The rule is not valid, nothing was changed:\n"
            . "- document.steps.0: There is no action media_burn.\n"
            . '- document.trigger: Nothing sends this event.'));
    }

    /** @param array<string, mixed> $payload */
    private function answersChanges(array $payload): void
    {
        $this->gateway->answers['SaveRule'] = new Reply(['createAutomationRule' => $payload]);
        $this->gateway->answers['ChangeRule'] = new Reply(['updateAutomationRule' => $payload]);
        $this->gateway->answers['SwitchRule'] = new Reply(['enableAutomationRule' => $payload]);
        $this->gateway->answers['SwitchRuleOff'] = new Reply(['disableAutomationRule' => $payload]);
    }
}
