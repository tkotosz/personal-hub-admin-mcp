<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MoveFile\MoveFile;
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

final readonly class MoveFileContext implements Context
{
    private const array MOVED = ['id' => 'file-1', 'path' => 'inventory/item 1/manual.pdf', 'name' => 'manual.pdf'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the files service moves files')]
    public function moves(): void
    {
        $this->answers(self::MOVED);
    }

    #[Given('the move is refused with :code')]
    public function refuses(string $code): void
    {
        $this->gateway->answers['MoveFile'] = new Reply(['moveFile' => [
            'file' => null,
            'userErrors' => [['path' => ['to'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('/^the move answer (.+)$/')]
    public function isUnusable(string $problem): void
    {
        match ($problem) {
            'does not come' => $this->gateway->answers['MoveFile'] = new Problem('uncertain', 'No answer came.'),
            'has no id' => $this->answers(['id' => null] + self::MOVED),
            'has no path' => $this->answers(['path' => null] + self::MOVED),
            'has no name' => $this->answers(['name' => null] + self::MOVED),
            default => throw new RuntimeException("Unknown problem $problem"),
        };
    }

    #[When('the owner\'s agent moves :file to :path')]
    public function asksToMove(string $file, string $path): void
    {
        $this->last->value = $this->pipelines->run(MoveFile::class, new Input(['fileId' => $file, 'to' => $path]));
    }

    #[Then('the file is shown at :path, with where to see it')]
    public function shown(string $path): void
    {
        Assert::eq($this->last->value, new Reply(['file' => [
            'id' => 'file-1',
            'name' => 'manual.pdf',
            'path' => $path,
            'adminPath' => '/browse?path=inventory%2Fitem%201&file=file-1',
        ]]));
    }

    #[Then('only the new path was sent, with nothing about overwriting')]
    public function sent(): void
    {
        Assert::same($this->gateway->calls, [
            ['MoveFile', ['id' => 'file-1', 'to' => 'inventory/item 1/manual.pdf']],
        ]);
    }

    /** @param array<string, string|null> $file */
    private function answers(array $file): void
    {
        $this->gateway->answers['MoveFile'] = new Reply(['moveFile' => ['file' => $file, 'userErrors' => []]]);
    }
}
