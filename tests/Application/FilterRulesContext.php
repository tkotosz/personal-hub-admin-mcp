<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FilterRules\FilterRules;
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

final readonly class FilterRulesContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    private function rules(int $count): void
    {
        $rules = [];
        for ($i = 1; $i <= $count; ++$i) {
            $rules[] = [
                'id' => "r-$i", 'service' => 'gmail', 'kind' => 'MAIL', 'sender' => '@shop.example.test',
                'subject' => null,
                'keep' => $i % 2 === 0, 'reason' => 'shop mail', 'madeBy' => 'CLAUDE',
                'madeAt' => '2026-12-20T08:00:00.000Z',
                'unlisted' => 'not given',
            ];
        }
        $this->gateway->answers['FilterRules'] = new Reply(['brainFilterRules' => $rules]);
    }

    #[Given('Brain has two filter rules')]
    public function two(): void
    {
        $this->rules(2);
    }

    #[Given('Brain holds :count filter rules in all')]
    public function many(string $count): void
    {
        $this->rules((int)$count);
    }

    #[Given('Brain has a rule and a row that is no rule')]
    public function oneAndJunk(): void
    {
        $this->gateway->answers['FilterRules'] = new Reply(['brainFilterRules' => [['no id'], ['id' => 'r-1']]]);
    }

    #[Given('Brain gives no answer for the rules')]
    public function noAnswer(): void
    {
        $this->gateway->answers['FilterRules'] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[Given('Brain gives rules that are no list')]
    public function noList(): void
    {
        $this->gateway->answers['FilterRules'] = new Reply(['brainFilterRules' => ['id' => 'r-1']]);
    }

    #[When('I read the filter rules')]
    public function read(): void
    {
        $this->run([]);
    }

    #[When('I read the filter rules of the service :service')]
    public function readService(string $service): void
    {
        $this->run(['service' => $service]);
    }

    #[Then('I see both rules and that none was left out')]
    public function seeBoth(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same(
            BrainReplies::at($result, 'nodes'),
            [
                ['id' => 'r-1', 'service' => 'gmail', 'kind' => 'MAIL', 'sender' => '@shop.example.test',
                    'subject' => null,
                    'keep' => false, 'reason' => 'shop mail', 'madeBy' => 'CLAUDE',
                    'madeAt' => '2026-12-20T08:00:00.000Z'],
                ['id' => 'r-2', 'service' => 'gmail', 'kind' => 'MAIL', 'sender' => '@shop.example.test',
                    'subject' => null,
                    'keep' => true, 'reason' => 'shop mail', 'madeBy' => 'CLAUDE',
                    'madeAt' => '2026-12-20T08:00:00.000Z'],
            ],
        );
        Assert::same($result->data['totalCount'], 2);
        Assert::false($result->data['truncated']);
    }

    #[Then('Brain was asked for the rules of :service')]
    public function asked(string $service): void
    {
        Assert::same($this->gateway->variables, ['service' => $service]);
    }

    #[Then('I see only the rule, out of 2 rows')]
    public function seeOne(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data, ['nodes' => [['id' => 'r-1']], 'totalCount' => 2, 'truncated' => false]);
    }

    #[Then('I see 100 rules out of 120, and that some were left out')]
    public function seeCut(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::count($result->data['nodes'], 100);
        Assert::same($result->data['totalCount'], 120);
        Assert::true($result->data['truncated']);
    }

    #[Then('the rules are refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no request for rules')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(FilterRules::class, new Input($input));
    }
}
