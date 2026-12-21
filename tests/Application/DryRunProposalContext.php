<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\DryRunProposal\DryRunProposal;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class DryRunProposalContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    /** @param array<string, mixed> $run */
    private function outcome(array $run): void
    {
        $this->gateway->answers['DryRunProposal'] = new Reply(['brainDryRunProposal' => ['dryRun' => $run,
            'userErrors' => []]]);
    }

    #[Given('the intake would hold the mail')]
    public function hold(): void
    {
        $this->outcome([
            'outcome' => 'HOLD', 'reasons' => ['no rule covers this sender'], 'memoryId' => null,
            'choices' => [
                ['index' => 0, 'outcome' => 'KEEP', 'memoryId' => null, 'reasons' => ['keep it']],
                ['index' => 1, 'outcome' => 'FORGET', 'memoryId' => null, 'reasons' => ['forget it']],
            ],
        ]);
    }

    #[Given('the intake would keep the record')]
    public function keep(): void
    {
        $this->outcome(['outcome' => 'KEEP', 'reasons' => ['a rule keeps it'], 'memoryId' => null, 'choices' => []]);
    }

    #[Given('Brain refuses the record as invalid')]
    public function refuses(): void
    {
        $this->gateway->answers['DryRunProposal'] = BrainReplies::refused(
            'brainDryRunProposal',
            'INVALID_VALUE',
            'kind is not known.'
        );
    }

    #[Given('Brain gives no answer for the trial')]
    public function noAnswer(): void
    {
        $this->gateway->answers['DryRunProposal'] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[Given('Brain answers the trial without a decision')]
    public function noDecision(): void
    {
        $this->gateway->answers['DryRunProposal'] = new Reply(['brainDryRunProposal' => ['dryRun' => null,
            'userErrors' => []]]);
    }

    #[When('I try the mail :record of the service :service')]
    public function tryMail(string $record, string $service): void
    {
        $this->run([
            'service' => $service, 'recordId' => $record, 'kind' => 'MAIL', 'title' => 'Your order',
            'properties' => ['from' => 'shop@example.test'], 'smallCopy' => ['subject' => 'Your order'],
            'aliases' => ['order'],
            'happenedFrom' => '2026-12-20T08:00:00+01:00', 'evidence' => 'Thanks for your order.',
        ]);
    }

    #[When('I try a record with :problem')]
    public function invalid(string $problem): void
    {
        $valid = ['service' => 'gmail', 'recordId' => 'm-1', 'kind' => 'MAIL'];
        $this->run(match ($problem) {
            'no record ID' => array_diff_key($valid, ['recordId' => 1]),
            'a kind nobody knows' => ['kind' => 'GADGET'] + $valid,
            'a change nobody knows' => $valid + ['change' => 'MOVED'],
            'a service with capitals' => ['service' => 'Gmail'] + $valid,
            'properties that are a list' => $valid + ['properties' => ['a']],
            'an empty title' => $valid + ['title' => ' '],
            'a moment that is no date' => $valid + ['happenedTo' => 'later'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I see the intake would hold it, with its reasons and :count choices')]
    public function seeHold(string $count): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['outcome'], 'HOLD');
        Assert::same($result->data['reasons'], ['no rule covers this sender']);
        Assert::count($result->data['choices'], (int)$count);
    }

    #[Then('I see the intake would keep it')]
    public function seeKeep(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['outcome'], 'KEEP');
    }

    #[Then('Brain was given the mail as a record to look at')]
    public function given(): void
    {
        Assert::same($this->gateway->variables, ['input' => [
            'proposalId' => 'dry-run', 'title' => 'Your order', 'evidence' => 'Thanks for your order.',
            'happenedFrom' => '2026-12-20T08:00:00+01:00', 'properties' => ['from' => 'shop@example.test'],
            'smallCopy' => ['subject' => 'Your order'], 'source' => ['service' => 'gmail', 'recordId' => 'm-1'],
            'change' => 'OBSERVED', 'kind' => 'MAIL', 'aliases' => ['order'],
        ]]);
    }

    #[Then('the trial is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no record to look at')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(DryRunProposal::class, new Input($input));
    }
}
