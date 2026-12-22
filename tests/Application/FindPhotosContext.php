<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindPhotos\FindPhotos;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class FindPhotosContext implements Context
{
    private const array LAKE = PhotosContext::LAKE;

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the photos service finds two photos and has more')]
    public function twoOfMore(): void
    {
        $this->finds(true);
    }

    #[Given('the photos service finds two photos')]
    public function two(): void
    {
        $this->finds(false);
    }

    #[Given('the photos service answers with no page')]
    public function noPage(): void
    {
        $this->gateway->answers['FindPhotos'] = new Reply(['photos' => ['nodes' => []]]);
    }

    #[When('the owner looks through the photos')]
    public function looksForPhotos(): void
    {
        $this->find([]);
    }

    #[When('the owner looks for photos of :person within :meters m of the lake from :from to :to')]
    public function looksForPerson(string $person, string $meters, string $from, string $to): void
    {
        $this->find([
            'person' => $person, 'near' => [...self::LAKE, 'meters' => (int)$meters], 'from' => $from, 'to' => $to,
        ]);
    }

    #[When('the owner looks for :count videos with :text from the page :page')]
    public function looksForVideos(string $count, string $text, string $page): void
    {
        $this->find(['kind' => 'VIDEO', 'text' => $text, 'first' => (int)$count, 'after' => $page]);
    }

    #[When('/^the owner looks for photos with (.+)$/')]
    public function looksForInvalid(string $problem): void
    {
        $this->find(match ($problem) {
            'a day that does not exist' => ['from' => '2026-02-30'],
            'a moment without an offset' => ['from' => '2026-07-18T09:30:00'],
            'an end that is a word' => ['to' => 'yesterday'],
            'a point without a longitude' => ['near' => ['latitude' => 46.9]],
            'a latitude above 90' => ['near' => ['latitude' => 90.1, 'longitude' => 18]],
            'a longitude below -180' => ['near' => ['latitude' => 46.9, 'longitude' => -180.1]],
            'a distance of 0' => ['near' => [...self::LAKE, 'meters' => 0]],
            'a distance above 1000000' => ['near' => [...self::LAKE, 'meters' => 1_000_001]],
            'a point that is a text' => ['near' => 'the lake'],
            'only spaces as a person' => ['person' => '  '],
            'only spaces as words' => ['text' => '  '],
            'a kind nobody knows' => ['kind' => 'PAINTING'],
            'a page of 0' => ['first' => 0],
            'a page of 51' => ['first' => 51],
            'an empty page to start from' => ['after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('both photos are listed with their link')]
    public function bothListed(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['photos'], [
            PhotosContext::photo('photo-1'), PhotosContext::photo('photo-2'),
        ]);
        Assert::same($this->last->value->data['totalCount'], 30);
    }

    #[Then('the photos service was asked for :person within :meters m of the lake from :from to :to')]
    public function askedForPerson(string $person, string $meters, string $from, string $to): void
    {
        Assert::same($this->gateway->calls, [['FindPhotos', [
            'filter' => [
                'from' => $from, 'to' => $to, 'near' => [...self::LAKE, 'meters' => (int)$meters], 'person' => $person,
            ],
            'first' => 20, 'after' => null,
        ]]]);
    }

    #[Then('the photos service was asked for the latest 20')]
    public function askedForLatest(): void
    {
        Assert::same($this->gateway->calls, [['FindPhotos', ['filter' => null, 'first' => 20, 'after' => null]]]);
    }

    #[Then('the photos service was asked for :count videos with :text from the page :page')]
    public function askedForVideos(string $count, string $text, string $page): void
    {
        Assert::same($this->gateway->calls, [['FindPhotos', [
            'filter' => ['text' => $text, 'kind' => 'VIDEO'], 'first' => (int)$count, 'after' => $page,
        ]]]);
    }

    private function finds(bool $more): void
    {
        $this->gateway->answers['FindPhotos'] = new Reply(['photos' => [
            'nodes' => [PhotosContext::photo('photo-1'), PhotosContext::photo('photo-2')],
            'pageInfo' => ['hasNextPage' => $more, 'endCursor' => 'next-page'],
            'totalCount' => 30,
        ]]);
    }

    /** @param array<string, mixed> $input */
    private function find(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindPhotos::class, new Input($input));
    }
}
