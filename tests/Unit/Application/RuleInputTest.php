<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Files\FileInput;
use App\Application\Shared\Rules\RuleInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RuleInputTest extends TestCase
{
    private const array DOCUMENT = ['trigger' => ['event' => 'sync.item.received'], 'steps' => [['stop' => true]]];

    public function testADocumentHasATriggerAndSteps(): void
    {
        self::assertSame(self::DOCUMENT, RuleInput::document(self::DOCUMENT, 'document'));
        self::assertSame(self::DOCUMENT, RuleInput::documentToSave(self::DOCUMENT, 'document'));
    }

    #[DataProvider('wrongDocuments')]
    public function testADocumentWithoutThemIsRefused(mixed $document): void
    {
        $problem = new Problem('invalid_input', 'document needs a trigger and a list of steps, at least one.');
        self::assertEquals($problem, RuleInput::document($document, 'document'));
        self::assertEquals($problem, RuleInput::documentToSave($document, 'document'));
    }

    /** @return iterable<string, array{mixed}> */
    public static function wrongDocuments(): iterable
    {
        yield 'a text' => ['a rule'];
        yield 'no trigger' => [['steps' => [['stop' => true]]]];
        yield 'a trigger that is a text' => [['trigger' => 'manual', 'steps' => [['stop' => true]]]];
        yield 'no steps' => [['trigger' => ['manual' => []]]];
        yield 'an empty list of steps' => [['trigger' => ['manual' => []], 'steps' => []]];
        yield 'steps by name' => [['trigger' => ['manual' => []], 'steps' => ['one' => ['stop' => true]]]];
    }

    #[DataProvider('allowances')]
    public function testAStepThatCantBeTakenBackIsTheOwnersToSave(mixed $allowed): void
    {
        $document = ['steps' => [
            ['stop' => true],
            ['call' => 'mail_send', 'allowDestructive' => $allowed],
        ]] + self::DOCUMENT;
        self::assertSame($document, RuleInput::document($document, 'document'));
        self::assertEquals(
            new Problem('invalid_input', 'Step 2 has allowDestructive: a step that deletes, publishes or sends mail '
                . 'is allowed by the owner only. Give them the document to save in Admin (/automations), '
                . 'or put the step in a choice of an ask step: the owner sees it there each time, and picks it.'),
            RuleInput::documentToSave($document, 'document'),
        );
    }

    /** @return iterable<string, array{mixed}> anything but false: how the service reads it is not known here */
    public static function allowances(): iterable
    {
        yield 'true' => [true];
        yield 'a text' => ['true'];
        yield 'a number' => [1];
    }

    public function testAStepThatAllowsNothingIsFine(): void
    {
        $document = ['steps' => ['later', ['call' => 'media_add', 'allowDestructive' => false]]] + self::DOCUMENT;
        self::assertSame($document, RuleInput::documentToSave($document, 'document'));
    }

    public function testValuesByName(): void
    {
        self::assertSame([], RuleInput::map([], 'inputs'));
        self::assertSame(['title' => 'Night Ferry'], RuleInput::map(['title' => 'Night Ferry'], 'inputs'));
        $problem = new Problem('invalid_input', 'inputs must be an object of names and values.');
        self::assertEquals($problem, RuleInput::map(['Night Ferry'], 'inputs'));
        self::assertEquals($problem, RuleInput::map('Night Ferry', 'inputs'));
    }

    public function testYesOrNo(): void
    {
        self::assertTrue(RuleInput::yesOrNo(true, 'on'));
        self::assertFalse(RuleInput::yesOrNo(false, 'on'));
        self::assertEquals(
            new Problem('invalid_input', 'on must be true or false.'),
            RuleInput::yesOrNo('off', 'on'),
        );
    }

    public function testAFolder(): void
    {
        self::assertSame('documents/2026', FileInput::folder('documents/2026', 'path'));
        $longest = str_repeat('a', FileInput::MAX_PATH);
        self::assertSame($longest, FileInput::folder($longest, 'path'));
        $problem = new Problem(
            'invalid_input',
            'path must be a folder, such as documents/2026, without a / at its start or end.',
        );
        foreach (['/documents', 'documents/', 'documents/../inbox', '', "a\nb", "{$longest}a", 2026] as $wrong) {
            self::assertEquals($problem, FileInput::folder($wrong, 'path'));
        }
    }
}
