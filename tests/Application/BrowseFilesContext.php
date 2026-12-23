<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\BrowseFiles\BrowseFiles;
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

final readonly class BrowseFilesContext implements Context
{
    private const array FILE = [
        'id' => 'file-1', 'name' => 'quote.pdf', 'size' => 1200, 'mediaType' => 'application/pdf',
        'updatedAt' => '2026-12-20T10:00:00.000Z',
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the files service has the folders :one and :other')]
    public function hasFolders(string $one, string $other): void
    {
        $this->gateway->answers['ListTopFolders'] = new Reply(['folders' => [['name' => $one], ['name' => $other]]]);
    }

    #[Given('the files service has a folder with :file and the folder :folder')]
    public function hasFolder(string $file, string $folder): void
    {
        $this->gateway->answers['BrowseFiles'] = new Reply(['directory' => [
            'path' => 'documents/boiler',
            'directories' => [['path' => "documents/boiler/$folder", 'name' => $folder]],
            'files' => [
                'nodes' => [['name' => $file] + self::FILE],
                'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'],
                'totalCount' => 7,
            ],
        ]]);
    }

    #[Given('the files service knows no such folder')]
    public function knowsNone(): void
    {
        $this->gateway->answers['BrowseFiles'] = new Reply(['directory' => null]);
    }

    #[Given('the files service can\'t be reached')]
    public function isDown(): void
    {
        $down = new Problem('unavailable', 'Hub could not complete this read.');
        $this->gateway->answers = ['BrowseFiles' => $down, 'ListTopFolders' => $down];
    }

    #[Given('the files service answers with something else')]
    public function answersElse(): void
    {
        $this->gateway->answers = ['BrowseFiles' => new Reply([]), 'ListTopFolders' => new Reply([])];
    }

    #[Given('the files service answers with a folder of nothing')]
    public function answersNothing(): void
    {
        $this->gateway->answers['BrowseFiles'] = new Reply(['directory' => ['directories' => []]]);
    }

    #[When('the owner looks at the top of the files')]
    public function looksAtTop(): void
    {
        $this->run([]);
    }

    #[When('the owner looks into :folder')]
    public function looksInto(string $folder): void
    {
        $this->run(['path' => $folder]);
    }

    #[When('the owner looks at the :count files of :folder after :cursor')]
    public function looksFurther(int $count, string $folder, string $cursor): void
    {
        $this->run(['path' => $folder, 'first' => $count, 'after' => $cursor]);
    }

    #[When('/^the owner looks into a folder with (.+)$/')]
    public function looksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'a slash at its start' => ['path' => '/documents'],
            'a way up' => ['path' => 'documents/../inbox'],
            'a number as path' => ['path' => 2026],
            'a page of 101' => ['path' => 'documents', 'first' => 101],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the folders :one and :other are listed, and no files')]
    public function listedFolders(string $one, string $other): void
    {
        Assert::eq($this->last->value, new Reply([
            'path' => null,
            'folders' => [['path' => $one, 'name' => $one], ['path' => $other, 'name' => $other]],
            'files' => [],
            'totalCount' => 0,
            'nextCursor' => null,
        ]));
    }

    #[Then('the folder :folder is listed, and :file with where to see it, one of 7')]
    public function listed(string $folder, string $file): void
    {
        Assert::eq($this->last->value, new Reply([
            'path' => 'documents/boiler',
            'folders' => [['path' => $folder, 'name' => basename($folder)]],
            'files' => [
                ['name' => $file] + self::FILE
                    + ['adminPath' => '/browse?path=documents%2Fboiler&file=file-1'],
            ],
            'totalCount' => 7,
            'nextCursor' => 'cursor-2',
        ]));
    }

    #[Then('the files service was asked for the first 50 files of :folder')]
    public function askedForFirst(string $folder): void
    {
        Assert::eq($this->gateway->calls, [['BrowseFiles', ['path' => $folder, 'first' => 50]]]);
    }

    #[Then('the files service was asked for the first :count files of :folder after :cursor')]
    public function askedForMore(int $count, string $folder, string $cursor): void
    {
        Assert::eq($this->gateway->calls, [
            ['BrowseFiles', ['path' => $folder, 'first' => $count, 'after' => $cursor]],
        ]);
    }

    #[Then('nothing is asked of the files service')]
    public function askedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(BrowseFiles::class, new Input($input));
    }
}
