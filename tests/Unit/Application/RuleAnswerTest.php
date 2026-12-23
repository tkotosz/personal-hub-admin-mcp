<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Rules\RuleAnswer;
use App\Application\Shared\Rules\RuleRows;
use App\Domain\Problem;
use App\Domain\Reply;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RuleAnswerTest extends TestCase
{
    private const string START = "The rule is not valid, nothing was changed:\n";

    public function testEverythingWrongIsToldAtItsPlace(): void
    {
        self::assertEquals(
            new Problem('invalid_input', self::START . "- document.steps.0: No such action.\n- No name.\n- No path."),
            RuleAnswer::wrongInDocument([
                ['path' => ['document', 'steps', '0', 7], 'code' => 'INVALID', 'message' => 'No such action.'],
                ['path' => [], 'code' => 'INVALID', 'message' => 'No name.'],
                ['message' => 'No path.'],
            ]),
        );
    }

    public function testALongMessageIsCut(): void
    {
        self::assertEquals(
            new Problem('invalid_input', self::START . '- ' . str_repeat('é', 300)),
            RuleAnswer::wrongInDocument([['message' => str_repeat('é', 301)]]),
        );
    }

    public function testOnlyTheFirstTwentyAreTold(): void
    {
        $lines = implode("\n", array_fill(0, 20, '- Wrong.'));
        self::assertEquals(
            new Problem('invalid_input', self::START . $lines),
            RuleAnswer::wrongInDocument(array_fill(0, 20, ['message' => 'Wrong.'])),
        );
        self::assertEquals(
            new Problem('invalid_input', self::START . $lines . "\nand 2 more."),
            RuleAnswer::wrongInDocument(array_fill(0, 22, ['message' => 'Wrong.'])),
        );
    }

    #[DataProvider('otherErrors')]
    public function testAnythingElseIsNotAboutTheDocument(mixed $errors): void
    {
        self::assertNull(RuleAnswer::wrongInDocument($errors));
    }

    /** @return iterable<string, array{mixed}> */
    public static function otherErrors(): iterable
    {
        yield 'none' => [[]];
        yield 'nothing' => [null];
        yield 'a text' => ['wrong'];
        yield 'one that is no error' => [[['message' => 'Wrong.'], 'wrong']];
        yield 'one without a message' => [[['message' => 'Wrong.'], ['code' => 'INVALID']]];
        yield 'a rule that is gone' => [[['message' => 'No such rule.', 'code' => 'NOT_FOUND']]];
    }

    public function testTheRuleOfAChange(): void
    {
        $saved = new Reply(['save' => ['rule' => ['id' => 'rule-1'], 'userErrors' => []]]);
        self::assertSame(['id' => 'rule-1'], RuleAnswer::saved($saved, 'save'));

        $refused = new Reply(['save' => ['rule' => null, 'userErrors' => [['message' => 'Wrong.']]]]);
        self::assertEquals(new Problem('invalid_input', self::START . '- Wrong.'), RuleAnswer::saved($refused, 'save'));

        $gone = new Reply(['save' => ['rule' => null, 'userErrors' => [
            ['message' => 'No such rule.', 'code' => 'NOT_FOUND'],
        ]]]);
        self::assertEquals(
            new Problem(
                'not_found',
                'Nothing was changed (NOT_FOUND): No such rule. Find its current ID with list_rules.',
            ),
            RuleAnswer::saved($gone, 'save'),
        );
    }

    public function testAChangeThatIsNotConfirmed(): void
    {
        $uncertain = new Problem(
            'uncertain',
            'The change may already be saved. Look at list_rules before trying again.',
        );
        self::assertEquals($uncertain, RuleAnswer::saved(new Reply([]), 'save'));
        self::assertEquals($uncertain, RuleAnswer::saved(new Reply(['save' => 'yes']), 'save'));
        self::assertEquals($uncertain, RuleAnswer::saved(new Problem('uncertain', 'No answer.'), 'save'));
    }

    public function testRowsSayWhereAdminShowsThem(): void
    {
        self::assertSame('/automations?rule=a%2Fb', RuleRows::rule(['id' => 'a/b'])['adminPath']);
        self::assertNull(RuleRows::rule([])['adminPath']);
        $rule = RuleRows::rule(['id' => 'rule-1', 'name' => 'New ferries', 'secret' => 'x']);
        self::assertSame('New ferries', $rule['name']);
        self::assertNull($rule['pausedReason']);
        self::assertArrayNotHasKey('secret', $rule);
        self::assertSame(
            ['/automations?run=run-1', '/automations?run=run-2'],
            array_column(RuleRows::runs(['nodes' => ['x', ['id' => 'run-1'], ['id' => 'run-2']]]), 'adminPath'),
        );
        self::assertSame([], RuleRows::runs(['nodes' => null]));
        self::assertSame([], RuleRows::runs(null));
    }
}
