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

/** The links there are, and what was asked of the shares service. */
final readonly class LinksContext implements Context
{
    public const array PAGE = [
        'id' => 'share-page', 'url' => 'https://share.example.test/pg', 'fileName' => 'plan.html', 'asPage' => true,
        'expiresAt' => '2027-01-09T08:00:00.000Z',
    ];
    public const array DOWNLOAD = [
        'id' => 'share-download', 'url' => 'https://share.example.test/dl', 'fileName' => 'plan.pdf',
        'asPage' => false, 'expiresAt' => null,
    ];

    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the shares service has a page link and a download link')]
    public function hasLinks(): void
    {
        $this->gateway->answers['WorkingShares'] = self::links([self::DOWNLOAD, self::PAGE], null);
        $this->works();
    }

    #[Given('the shares service has the page link on its second page of links')]
    public function hasManyLinks(): void
    {
        $this->gateway->queue['WorkingShares'] = [
            self::links([self::DOWNLOAD], 'cursor-2'),
            self::links([self::PAGE], null),
        ];
        $this->works();
    }

    #[Given('the shares service can\'t be reached')]
    public function isDown(): void
    {
        $this->gateway->answers['WorkingShares'] = new Problem('unavailable', 'Made up for the test.');
    }

    #[Then('the shares service is asked nothing')]
    public function askedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('no link was changed')]
    public function changedNothing(): void
    {
        Assert::same($this->gateway->calls, [['WorkingShares', ['after' => null]]]);
    }

    private function works(): void
    {
        $this->gateway->answers['MoveShare'] = new Reply(['updateShare' => [
            'share' => self::PAGE, 'userErrors' => [],
        ]]);
    }

    /** @param list<array<string, mixed>> $links */
    private static function links(array $links, ?string $next): Reply
    {
        return new Reply(['shares' => [
            'nodes' => $links,
            'pageInfo' => ['hasNextPage' => $next !== null, 'endCursor' => $next ?? 'last'],
            'totalCount' => 2,
        ]]);
    }
}
