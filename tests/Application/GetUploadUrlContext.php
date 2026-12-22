<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetUploadUrl\GetUploadUrl;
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

final readonly class GetUploadUrlContext implements Context
{
    private const array UPLOAD = [
        'url' => 'https://api.example/uploads/once-only',
        'path' => 'inbox/invoice.pdf',
        'expiresAt' => '2027-01-15T10:15:00+00:00',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the files service gives upload addresses')]
    public function gives(): void
    {
        $this->answers(self::UPLOAD);
    }

    #[Given('uploads are refused with :code')]
    public function refuses(string $code): void
    {
        $this->gateway->answers['GetUploadUrl'] = new Reply(['createUploadUrl' => [
            'upload' => null,
            'userErrors' => [['path' => ['name'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('/^the upload answer (.+)$/')]
    public function isUnusable(string $problem): void
    {
        match ($problem) {
            'does not come' => $this->gateway->answers['GetUploadUrl'] = new Problem('uncertain', 'No answer came.'),
            'has no path' => $this->answers(['path' => null] + self::UPLOAD),
            'has no address' => $this->answers(['url' => null] + self::UPLOAD),
            'has no expiry' => $this->answers(['expiresAt' => null] + self::UPLOAD),
            default => throw new RuntimeException("Unknown problem $problem"),
        };
    }

    #[When('the owner\'s agent asks for a place for :name')]
    public function asks(string $name): void
    {
        $this->asksAs($name, 'application/pdf');
    }

    #[When('the owner\'s agent asks for a place for :name as :type')]
    public function asksAs(string $name, string $type): void
    {
        $this->last->value = $this->pipelines->run(
            GetUploadUrl::class,
            new Input(['name' => $name, 'mediaType' => $type]),
        );
    }

    #[Then('the address, the path :path and when it expires are given')]
    public function given(string $path): void
    {
        Assert::eq($this->last->value, new Reply(['path' => $path] + self::UPLOAD));
    }

    #[Then('the files service was asked for :name as :type')]
    public function wasAsked(string $name, string $type): void
    {
        Assert::same($this->gateway->calls, [['GetUploadUrl', ['name' => $name, 'mediaType' => $type]]]);
    }

    #[Then('the files service is asked nothing')]
    public function askedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the problem names no address')]
    public function namesNone(): void
    {
        Assert::isInstanceOf($this->last->value, Problem::class);
        Assert::notContains($this->last->value->message, 'https:');
        Assert::notContains($this->last->value->message, 'once-only');
    }

    /** @param array<string, string|null> $upload */
    private function answers(array $upload): void
    {
        $this->gateway->answers['GetUploadUrl'] = new Reply([
            'createUploadUrl' => ['upload' => $upload, 'userErrors' => []],
        ]);
    }
}
