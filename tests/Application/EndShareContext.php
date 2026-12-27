<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\EndShare\EndShare;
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

final readonly class EndShareContext implements Context
{
    private const string DAY = '2027-01-02T08:00:00.000Z';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('/^the end (does not come|comes without its day|comes without the link)$/')]
    public function isUnusable(string $problem): void
    {
        $this->gateway->answers['EndShare'] = match ($problem) {
            'does not come' => new Problem('uncertain', 'No answer came.'),
            'comes without its day' => self::ended(['revokedAt' => null] + LinksContext::PAGE),
            'comes without the link' => self::ended(['revokedAt' => self::DAY, 'url' => null] + LinksContext::PAGE),
            default => throw new RuntimeException("Unknown problem $problem"),
        };
    }

    #[When('the owner\'s agent ends the link :link')]
    public function ends(string $link): void
    {
        $this->gateway->answers['EndShare'] ??= self::ended(['revokedAt' => self::DAY] + match ($link) {
            'share-download' => LinksContext::DOWNLOAD,
            default => LinksContext::PAGE,
        });
        $this->last->value = $this->pipelines->run(EndShare::class, new Input(['link' => $link]));
    }

    #[Then('the ended link is shown as :address')]
    public function shown(string $address): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $link = $this->last->value->data['link'];
        Assert::isArray($link);
        Assert::same($link['url'], $address);
        Assert::same(array_keys($link), ['shareId', 'url', 'fileName', 'adminPath']);
    }

    #[Then('only :id was ended')]
    public function endedOnly(string $id): void
    {
        Assert::same($this->gateway->calls, [['WorkingShares', ['after' => null]], ['EndShare', ['id' => $id]]]);
    }

    /** @param array<string, mixed> $share */
    private static function ended(array $share): Reply
    {
        return new Reply(['revokeShare' => ['share' => $share, 'userErrors' => []]]);
    }
}
