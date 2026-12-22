<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddItemNote\AddItemNote;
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

final readonly class AddItemNoteContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory adds notes and pages')]
    public function works(): void
    {
        $item = ['id' => 'item-1', 'name' => 'Tent'];
        $this->gateway->answers['AddItemNote'] = InventoryReplies::done(
            'add the note',
            ['item' => $item, 'entry' => InventoryReplies::note('entry-1', 'The zip was replaced under warranty.')],
        );
        $this->gateway->answers['AddItemLink'] = InventoryReplies::done(
            'add the page',
            ['item' => $item, 'entry' => InventoryReplies::note('entry-2', '')],
        );
    }

    #[When('the owner notes on :item that :text')]
    public function notes(string $item, string $text): void
    {
        $this->run(['itemId' => $item, 'text' => $text]);
    }

    #[When('the owner adds the page :page titled :title to :item')]
    public function addsPage(string $page, string $title, string $item): void
    {
        $this->run(['itemId' => $item, 'url' => $page, 'title' => $title]);
    }

    #[When('/^the owner adds to "([^"]+)" (.+)$/')]
    public function addsInvalid(string $item, string $problem): void
    {
        $note = ['text' => 'New pegs.'];
        $page = ['url' => 'https://outdoor.example/ridge-2'];
        $title = ['title' => 'Ridge 2 manual'];
        $this->run(['itemId' => $item] + match ($problem) {
            'nothing' => [],
            'a note and a page' => $note + $page + $title,
            'a note with a title' => $note + $title,
            'a page without title' => $page,
            'a title without page' => $title,
            'a page that is none' => ['url' => 'the manual'] + $title,
            'a note of only spaces' => ['text' => '  '],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the entry :entry is shown on the item, with where to see it')]
    public function shown(string $entry): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $data = $this->last->value->data;
        Assert::same($data['item'], ['id' => 'item-1', 'name' => 'Tent', 'adminPath' => '/inventory?item=item-1']);
        Assert::isArray($data['entry']);
        Assert::same($data['entry']['id'], $entry);
    }

    #[Then('the inventory was given the note :text for :item')]
    public function givenNote(string $text, string $item): void
    {
        Assert::same($this->gateway->calls, [['AddItemNote', ['input' => ['itemId' => $item, 'text' => $text]]]]);
    }

    #[Then('the inventory was given the page :page titled :title for :item')]
    public function givenPage(string $page, string $title, string $item): void
    {
        Assert::same($this->gateway->calls, [
            ['AddItemLink', ['input' => ['itemId' => $item, 'url' => $page, 'title' => $title]]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddItemNote::class, new Input($input));
    }
}
