<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Questions\QuestionAnswer;
use App\Application\Shared\Questions\QuestionInput;
use App\Domain\Problem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuestionInputTest extends TestCase
{
    public function testTheLargestQuestionIsTaken(): void
    {
        $steps = array_fill(0, 10, ['stop' => true]);
        $choices = array_fill(0, 5, ['label' => str_repeat('é', 60), 'do' => $steps]);
        self::assertSame($choices, QuestionInput::choices($choices, 'choices'));
    }

    public function testOnlyWhatAChoiceIsMadeOfIsSent(): void
    {
        self::assertSame(
            [['label' => 'Yes', 'do' => []]],
            QuestionInput::choices([['label' => 'Yes', 'color' => 'red']], 'choices'),
        );
    }

    #[DataProvider('wrongChoices')]
    public function testWrongChoicesAreRefusedAtTheirPlace(mixed $choices, string $message): void
    {
        self::assertEquals(new Problem('invalid_input', $message), QuestionInput::choices($choices, 'choices'));
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function wrongChoices(): iterable
    {
        $list = 'choices must be a list of 1 to 5 choices.';
        $yes = ['label' => 'Yes'];
        yield 'a word' => ['Yes', $list];
        yield 'none' => [[], $list];
        yield 'by name' => [['yes' => $yes], $list];
        yield 'six' => [array_fill(0, 6, $yes), $list];
        yield 'a word as choice' => [[$yes, 'No'], 'Choice 2 needs a label.'];
        yield 'no label' => [
            [$yes, $yes, ['do' => []]],
            'Choice 3: label must be 1 to 60 characters, not only spaces.',
        ];
        $steps = 'Choice 1: do must be a list of at most 10 steps.';
        yield 'a word as steps' => [[$yes + ['do' => 'stop']], $steps];
        yield 'steps by name' => [[$yes + ['do' => ['first' => ['stop' => true]]]], $steps];
        yield 'eleven steps' => [[$yes + ['do' => array_fill(0, 11, ['stop' => true])]], $steps];
    }

    public function testOnlyAPathOfAdminIsALink(): void
    {
        $problem = new Problem('invalid_input', 'link must be a path in the Admin app, starting with /.');
        foreach (['bills', '//example.com', 'https://example.com/', '', 7, null] as $wrong) {
            self::assertEquals($problem, QuestionInput::link($wrong, 'link'));
        }
        self::assertEquals(
            new Problem('invalid_input', 'expiresIn must be a length of time: 90m, 12h or 14d.'),
            QuestionInput::duration(14, 'expiresIn'),
        );
    }

    public function testTheAnswerIsTheLabelOfTheChoiceMade(): void
    {
        $choices = [['index' => 1, 'label' => 'Yes'], ['index' => 2, 'label' => 'No']];
        $row = QuestionAnswer::row(['choice' => 2, 'choices' => $choices]);
        self::assertSame(['Yes', 'No'], $row['choices']);
        self::assertSame('No', $row['answer']);
    }

    public function testLengthsOfTimeAndPaths(): void
    {
        foreach (['90m', '12h', '999999d'] as $duration) {
            self::assertSame($duration, QuestionInput::duration($duration, 'expiresIn'));
        }
        foreach (['0d', '1w', 'x1d', "1d\n", '1000000d'] as $wrong) {
            self::assertNotSame($wrong, QuestionInput::duration($wrong, 'expiresIn'));
        }
        foreach (['/', '/bills?bill=1'] as $path) {
            self::assertSame($path, QuestionInput::link($path, 'link'));
        }
    }

    public function testAQuestionThatIsNotAsExpectedStillReads(): void
    {
        $empty = [
            'id' => null, 'question' => null, 'status' => null, 'choices' => [], 'answer' => null, 'comment' => null,
            'error' => null, 'runId' => null, 'askedAt' => null, 'expiresAt' => null, 'endedAt' => null,
            'adminPath' => null,
        ];
        self::assertSame($empty, QuestionAnswer::row([]));
        self::assertSame(
            array_replace($empty, ['choices' => ['Yes']]),
            QuestionAnswer::row(['choice' => 4, 'choices' => [
                'one', ['label' => 'No index'], ['index' => 0, 'label' => 'Yes'],
            ]]),
        );
        self::assertSame('/decisions/a%2Fb', QuestionAnswer::row(['id' => 'a/b'])['adminPath']);
    }
}
