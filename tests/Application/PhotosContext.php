<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** What the photo tools share: the photos service being down, and a photo it knows. */
final readonly class PhotosContext implements Context
{
    public const array LAKE = ['latitude' => 46.9, 'longitude' => 18];

    public function __construct(private InMemoryGateway $gateway)
    {
    }

    #[Given('the photos service is down')]
    public function down(): void
    {
        foreach (['FindPhotos', 'GetPhoto'] as $read) {
            $this->gateway->answers[$read] = new Problem('unavailable', 'Hub could not complete this read.');
        }
    }

    #[Then('the photos service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @return array<string, mixed> */
    public static function photo(string $id): array
    {
        return [
            'id' => $id, 'link' => "https://photos.google.com/photo/$id", 'fileName' => 'IMG_0001.jpg',
            'kind' => 'PHOTO', 'takenAt' => '2026-07-18T09:30:00.000Z', 'position' => self::LAKE,
            'description' => 'The lake at dawn', 'people' => ['Anna Example'], 'durationSeconds' => null,
        ];
    }
}
