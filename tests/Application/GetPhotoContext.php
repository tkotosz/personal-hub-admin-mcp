<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetPhoto\GetPhoto;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetPhotoContext implements Context
{
    private const string PICTURE = 'UklGRg==';

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the photos service answers with no photo')]
    public function noPhoto(): void
    {
        $this->gateway->answers['GetPhoto'] = new Reply(['other' => null]);
    }

    #[Given('the photos service answers with a text')]
    public function aText(): void
    {
        $this->gateway->answers['GetPhoto'] = new Reply(['photo' => 'photo-1']);
    }

    #[Given('the photos service has no such photo')]
    public function noSuchPhoto(): void
    {
        $this->gateway->answers['GetPhoto'] = new Reply(['photo' => null]);
    }

    #[Given('/^the photos service has the photo "([^"]+)" with (a small picture|no small picture|an empty picture)$/')]
    public function hasPhoto(string $id, string $picture): void
    {
        $this->gateway->answers['GetPhoto'] = new Reply(['photo' => [
            ...PhotosContext::photo($id), 'width' => 4000, 'height' => 3000, 'camera' => 'Example One',
            'thumbnail' => match ($picture) {
                'a small picture' => self::PICTURE,
                'an empty picture' => '',
                default => null,
            },
        ]]);
    }

    #[When('the owner looks at the photo :id')]
    public function looksAt(string $id): void
    {
        $this->last->value = $this->pipelines->run(
            GetPhoto::class,
            new Input($id === 'none' ? [] : ['photoId' => $id]),
        );
    }

    #[Then('the photo is told with its size and its camera')]
    public function photoIsTold(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, ['photo' => [
            ...PhotosContext::photo('photo-1'), 'width' => 4000, 'height' => 3000, 'camera' => 'Example One',
            'pictureShown' => $this->last->value->picture !== null,
        ]]);
    }

    #[Then('its small picture is shown')]
    public function pictureIsShown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->picture, self::PICTURE);
    }

    #[Then('no picture is shown')]
    public function noPictureIsShown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::null($this->last->value->picture);
    }

    #[Then('the photos service was asked for the photo :id')]
    public function askedForPhoto(string $id): void
    {
        Assert::same($this->gateway->calls, [['GetPhoto', ['id' => $id]]]);
    }
}
