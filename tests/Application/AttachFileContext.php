<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AttachFile\AttachFile;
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

final readonly class AttachFileContext implements Context
{
    private const string MEMORY = 'owner/01a00000-0000-7000-8000-000000000001';

    private const array OPERATIONS = [
        'item' => ['AttachItemFile', 'addItemFile'],
        'purchase' => ['AttachPurchaseFile', 'addPurchaseFile'],
        'memory' => ['AttachMemoryFile', 'attachBrainFile'],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the file :file is at :path')]
    public function isAt(string $file, string $path): void
    {
        $this->isRead(['id' => $file, 'path' => $path]);
        $this->answers('AttachItemFile', 'addItemFile', [
            'entry' => ['id' => 'entry-7'],
            'item' => ['id' => 'item-1', 'name' => 'Tent'],
        ]);
        $this->answers('AttachPurchaseFile', 'addPurchaseFile', [
            'purchase' => ['id' => 'order-1', 'shop' => 'Example Shop'],
        ]);
        $this->answers('AttachMemoryFile', 'attachBrainFile', [
            'memory' => ['id' => self::MEMORY, 'title' => 'Home insurance'],
            'actionId' => 'action-7',
        ]);
    }

    #[Given('the file :file is a film of 3 gigabytes')]
    public function isLarge(string $file): void
    {
        $this->isAt($file, 'documents/2026/film.mp4');
        $this->isRead(['path' => 'documents/2026/film.mp4', 'size' => 3_000_000_000]);
    }

    #[Given('/^the file "file-1" (is (?:not there|deleted|still in inbox)|has no .+|gets (?:no|another) answer)$/')]
    public function isInState(string $state): void
    {
        match ($state) {
            'is not there' => $this->gateway->answers['ReadFile'] = new Reply(['file' => null]),
            'is deleted' => $this->isRead(['deletedAt' => '2027-01-01T08:00:00.000Z']),
            'is still in inbox' => $this->isRead(['path' => 'inbox/paper.pdf']),
            'has no path' => $this->isRead(['path' => null]),
            'has no name' => $this->isRead(['name' => null]),
            'gets no answer' => $this->gateway->answers['ReadFile']
                = new Problem('unavailable', 'Hub could not complete this read.'),
            'gets another answer' => $this->gateway->answers['ReadFile'] = new Reply(['folder' => null]),
            default => throw new RuntimeException("Unknown state $state"),
        };
    }

    #[Given('/^the (item|purchase|memory) refuses it with "([^"]+)"$/')]
    public function refuses(string $target, string $code): void
    {
        [$operation, $field] = self::OPERATIONS[$target];
        $this->gateway->answers[$operation] = new Reply([$field => [
            'userErrors' => [['path' => null, 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('/^the (item|purchase|memory) does not confirm it$/')]
    public function doesNotConfirm(string $target): void
    {
        [$operation, $field] = self::OPERATIONS[$target];
        $this->answers($operation, $field, ['entry' => null, 'item' => null, 'purchase' => null, 'memory' => null]);
    }

    #[When('/^the owner\'s agent attaches "([^"]+)" to the item "([^"]+)" as "([^"]+)"$/')]
    public function attachesToItem(string $file, string $item, string $role): void
    {
        $this->run(['fileId' => $file, 'itemId' => $item, 'role' => $role]);
    }

    #[When('/^the owner\'s agent attaches "([^"]+)" to the purchase "([^"]+)"$/')]
    public function attachesToPurchase(string $file, string $purchase): void
    {
        $this->run(['fileId' => $file, 'purchaseId' => $purchase]);
    }

    #[When('/^the owner\'s agent attaches "([^"]+)" to (?:a|the) (item|purchase|memory)$/')]
    public function attaches(string $file, string $target): void
    {
        $this->run(['fileId' => $file] + match ($target) {
            'item' => ['itemId' => 'item-1'],
            'purchase' => ['purchaseId' => 'order-1'],
            default => ['memoryId' => self::MEMORY],
        });
    }

    #[When('/^the owner\'s agent attaches a file with (.+)$/')]
    public function attachesWith(string $problem): void
    {
        $file = ['fileId' => 'file-1'];
        $item = ['itemId' => 'item-1'];
        $this->run(match ($problem) {
            'nothing to put it on' => $file,
            'an item and a purchase' => $file + $item + ['purchaseId' => 'order-1'],
            'a memory that is none' => $file + ['memoryId' => 'memory-1'],
            'a role on a memory' => $file + ['memoryId' => self::MEMORY, 'role' => 'MANUAL'],
            'a role that is none' => $file + $item + ['role' => 'SELFIE'],
            'no file' => $item,
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the file is shown on the :kind :name')]
    public function shownOn(string $kind, string $name): void
    {
        $this->shown($kind, $name, null, null);
    }

    #[Then('the file is shown on the :kind :name, and can be taken off as entry :entry')]
    public function shownAsEntry(string $kind, string $name, string $entry): void
    {
        $this->shown($kind, $name, $entry, null);
    }

    #[Then('the file is shown on the :kind :name, and can be undone as action :action')]
    public function shownAsAction(string $kind, string $name, string $action): void
    {
        $this->shown($kind, $name, null, $action);
    }

    #[Then('the item was given the file as it is, as :role')]
    public function itemWasGiven(string $role): void
    {
        $file = ['path' => 'inventory/item-1/manual.pdf', 'name' => 'manual.pdf'];
        $this->given('AttachItemFile', ['itemId' => 'item-1'], $file, ['role' => $role]);
    }

    #[Then('the purchase was given the file as it is')]
    public function purchaseWasGiven(): void
    {
        $file = ['path' => 'inventory/purchases/order-1/invoice.pdf', 'name' => 'invoice.pdf'];
        $this->given('AttachPurchaseFile', ['purchaseId' => 'order-1'], $file, []);
    }

    #[Then('the memory was given the file as it is')]
    public function memoryWasGiven(): void
    {
        $file = ['path' => 'brain/contract/m1/policy.pdf', 'name' => 'policy.pdf'];
        $this->given('AttachMemoryFile', ['memoryId' => self::MEMORY], $file, []);
    }

    #[Then('the item was given the file without a size')]
    public function withoutSize(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $input = $this->gateway->variables['input'] ?? null;
        Assert::isArray($input);
        Assert::keyNotExists($input, 'size');
    }

    #[Then('nothing is attached')]
    public function nothingAttached(): void
    {
        Assert::same($this->gateway->calls, [['ReadFile', ['id' => 'file-1']]]);
    }

    private function shown(string $kind, string $name, ?string $entry, ?string $action): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $data = $this->last->value->data;
        [$id, $admin] = match ($kind) {
            'ITEM' => ['item-1', '/inventory?item=item-1'],
            'PURCHASE' => ['order-1', '/inventory?purchase=order-1'],
            default => [self::MEMORY, '/brain/memories/' . self::MEMORY],
        };
        Assert::same($data['attachedTo'], ['kind' => $kind, 'id' => $id, 'name' => $name, 'adminPath' => $admin]);
        Assert::isArray($data['file']);
        Assert::same(array_keys($data['file']), ['id', 'name', 'path', 'adminPath']);
        Assert::same($data['entryId'], $entry);
        Assert::same($data['actionId'], $action);
    }

    /**
     * @param array<string, string> $target
     * @param array<string, string> $file
     * @param array<string, string> $role
     */
    private function given(string $operation, array $target, array $file, array $role): void
    {
        Assert::same($this->gateway->calls, [
            ['ReadFile', ['id' => 'file-1']],
            [$operation, ['input' => [
                ...$target, 'fileId' => 'file-1', ...$file, 'mediaType' => 'application/pdf', 'size' => 48213, ...$role,
            ]]],
        ]);
    }

    /** @param array<string, mixed> $different */
    private function isRead(array $different): void
    {
        $path = $different['path'] ?? 'documents/2026/paper.pdf';
        Assert::string($path);
        $this->gateway->answers['ReadFile'] = new Reply(['file' => $different + [
            'id' => 'file-1', 'path' => $path, 'name' => basename($path), 'mediaType' => 'application/pdf',
            'size' => 48213.0, 'deletedAt' => null,
        ]]);
    }

    /** @param array<string, mixed> $payload */
    private function answers(string $operation, string $field, array $payload): void
    {
        $this->gateway->answers[$operation] = new Reply([$field => $payload + ['userErrors' => []]]);
    }

    /** @param array<string, string> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AttachFile::class, new Input($input));
    }
}
