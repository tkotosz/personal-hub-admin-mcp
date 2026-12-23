<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Shared\Questions\QuestionAnswer;
use App\Application\Shared\Questions\QuestionInput;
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
