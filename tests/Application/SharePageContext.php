<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SharePage\SharePage;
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

final readonly class SharePageContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the shares service publishes pages')]
    public function publishes(): void
    {
        $this->answers(LinksContext::PAGE);
    }

    #[Given('the shares service publishes pages that never end')]
    public function publishesForGood(): void
    {
        $this->answers(['expiresAt' => null] + LinksContext::PAGE);
    }

    #[Given('the page is refused with :code')]
    public function refuses(string $code): void
    {
        $this->gateway->answers['SharePage'] = new Reply(['createShare' => [
            'share' => null,
            'userErrors' => [['path' => ['input'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('/^the page answer (.+)$/')]
    public function isUnusable(string $problem): void
    {
        match ($problem) {
            'does not come' => $this->gateway->answers['SharePage'] = new Problem('uncertain', 'No answer came.'),
            'has no id' => $this->answers(['id' => null] + LinksContext::PAGE),
            'has no address' => $this->answers(['url' => null] + LinksContext::PAGE),
            'has no name' => $this->answers(['fileName' => null] + LinksContext::PAGE),
            'is no page' => $this->answers(['asPage' => false] + LinksContext::PAGE),
            default => throw new RuntimeException("Unknown problem $problem"),
        };
    }

    #[When('the owner\'s agent shares the page :file for :days days')]
    public function sharesFor(string $file, int $days): void
    {
        $this->run(['fileId' => $file, 'expiresInDays' => $days]);
    }

    #[When('the owner\'s agent shares the page :file for good')]
    public function sharesForGood(string $file): void
    {
        $this->run(['fileId' => $file, 'expiresInDays' => null]);
    }

    #[When('the owner\'s agent shares the page :file without saying how long')]
    public function sharesWithoutEnd(string $file): void
    {
        $this->run(['fileId' => $file]);
    }

    #[When('the owner\'s agent puts :file behind :link')]
    public function replaces(string $file, string $link): void
    {
        $this->run(['fileId' => $file, 'replaces' => $link]);
    }

    #[When('the owner\'s agent puts :file behind :link for :days days')]
    public function replacesFor(string $file, string $link, int $days): void
    {
        $this->run(['fileId' => $file, 'replaces' => $link, 'expiresInDays' => $days]);
    }

    #[Then('the page\'s link is shown with when it ends')]
    public function shown(): void
    {
        $this->showsLink('2027-01-09T08:00:00.000Z');
    }

    #[Then('the page\'s link is shown without an end')]
    public function shownWithoutEnd(): void
    {
        $this->showsLink(null);
    }

    #[Then('/^the page was asked for with (\d+) days$/')]
    public function askedFor(int $days): void
    {
        Assert::same($this->gateway->calls, [['SharePage', ['fileId' => 'file-1', 'expiresInDays' => $days]]]);
    }

    #[Then('the page was asked for without an end')]
    public function askedForGood(): void
    {
        // left out, the shares service would take its own 30 days
        Assert::same($this->gateway->calls, [['SharePage', ['fileId' => 'file-1', 'expiresInDays' => null]]]);
    }

    #[Then('only the page\'s link got :file')]
    public function moved(string $file): void
    {
        Assert::same($this->gateway->calls, [
            ['WorkingShares', ['after' => null]],
            ['MoveShare', ['id' => 'share-page', 'fileId' => $file]],
        ]);
    }

    #[Then('both pages of links were looked at')]
    public function lookedAtBoth(): void
    {
        Assert::same(array_slice($this->gateway->calls, 0, 2), [
            ['WorkingShares', ['after' => null]],
            ['WorkingShares', ['after' => 'cursor-2']],
        ]);
    }

    private function showsLink(?string $ends): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['link'], [
            'shareId' => 'share-page',
            'url' => 'https://share.example.test/pg',
            'fileName' => 'plan.html',
            'expiresAt' => $ends,
            'adminPath' => '/shares',
        ]);
    }

    /** @param array<string, mixed> $share */
    private function answers(array $share): void
    {
        $this->gateway->answers['SharePage'] = new Reply(['createShare' => ['share' => $share, 'userErrors' => []]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SharePage::class, new Input($input));
    }
}
