<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReviewPile\ReviewPile;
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

final readonly class ReviewPileContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $lastResult,
        private InMemoryGateway $gateway,
    ) {
    }

    /** @return array<string, mixed> */
    private static function mail(string $id, string $subject): array
    {
        return [
            'proposalId' => $id, 'service' => 'gmail', 'recordId' => "m-$id", 'kind' => 'MAIL', 'title' => $subject,
            'sender' => 'shop@example.test', 'reasons' => ['no rule covers this sender'],
            'arrivedAt' => '2026-12-20T08:00:00.000Z',
            'choices' => [
                ['index' => 0, 'outcome' => 'KEEP', 'memoryId' => null, 'reasons' => ['keep it']],
                ['index' => 1, 'outcome' => 'FORGET', 'memoryId' => null, 'reasons' => ['forget it']],
            ],
            'unlisted' => 'not given',
        ];
    }

    /** @return array<string, mixed> the mail as the tool gives it: without what it does not name */
    private static function mailRow(string $id, string $subject): array
    {
        $mail = self::mail($id, $subject);
        unset($mail['unlisted']);

        return $mail;
    }

    /** @param list<mixed> $nodes */
    private function pile(array $nodes): void
    {
        $this->gateway->answers['ReviewPile'] = new Reply(['brainReviewPile' => [
            'nodes' => $nodes,
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'],
            'totalCount' => 7,
        ]]);
    }

    #[Given('the review pile holds two mails')]
    public function twoMails(): void
    {
        $this->pile([self::mail('p-1', 'Your order'), self::mail('p-2', 'A newsletter'), ['no id']]);
    }

    #[Given('the review pile holds a mail with a very long subject')]
    public function longSubject(): void
    {
        $this->pile([self::mail('p-1', str_repeat('long ', 100))]);
    }

    #[Given('Brain gives no answer for the pile')]
    public function noAnswer(): void
    {
        $this->gateway->answers['ReviewPile'] = new Problem('unavailable', 'Hub could not complete this read.');
    }

    #[Given('Brain gives a pile without its page')]
    public function noPage(): void
    {
        $this->gateway->answers['ReviewPile'] = new Reply(['brainReviewPile' => ['nodes' => [], 'totalCount' => 0]]);
    }

    #[When('I read the review pile')]
    public function read(): void
    {
        $this->run([]);
    }

    #[When('I read the review pile of the service :service asking for :count')]
    public function readService(string $service, string $count): void
    {
        $this->run(['service' => $service, 'first' => (int)$count, 'after' => 'cursor-1']);
    }

    #[When('I read the review pile with :problem')]
    public function readInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            '0 proposals' => ['first' => 0],
            '51 proposals' => ['first' => 51],
            'a service with capitals' => ['service' => 'Gmail'],
            'an empty cursor' => ['after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('I see both mails with their choices and that there is a next page')]
    public function seeBoth(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same($result->data['totalCount'], 7);
        Assert::same($result->data['pageInfo'], ['hasNextPage' => true, 'endCursor' => 'cursor-2']);
        Assert::eq(BrainReplies::at($result, 'nodes'), [
            self::mailRow('p-1', 'Your order'),
            self::mailRow('p-2', 'A newsletter'),
        ]);
        Assert::same($this->gateway->variables, ['service' => null, 'first' => 20, 'after' => null]);
    }

    #[Then('Brain was asked for :count proposals of :service')]
    public function asked(string $count, string $service): void
    {
        Assert::same($this->gateway->variables, ['service' => $service, 'first' => (int)$count, 'after' => 'cursor-1']);
    }

    #[Then('the subject is cut to 300 characters')]
    public function cut(): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same(BrainReplies::at($result, 'nodes', 0, 'title'), mb_substr(str_repeat('long ', 100), 0, 300));
    }

    #[Then('the pile is refused as :kind')]
    public function refused(string $kind): void
    {
        $result = $this->lastResult->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('Brain received no request for the pile')]
    public function nothingSent(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(ReviewPile::class, new Input($input));
    }
}
