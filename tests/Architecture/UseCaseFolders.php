<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Turnout\Pipeline\DomainError;

/**
 * What goes in a use case's folders (`src/Application/<UseCase>/`), checked by PHPStan (phpat;
 * registered in phpstan.dist.neon): its errors in `Error/` are domain errors, its command and the
 * values between its steps in `Data/` are values that don't change.
 */
final class UseCaseFolders
{
    public function testAUseCasesErrorsAreDomainErrors(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('/^App\\\\Application\\\\[^\\\\]+\\\\Error(\\\\|$)/', true))
            ->should()
            ->implement()
            ->classes(Selector::classname(DomainError::class))
            ->because('a domain error is a value the use case returns, never an exception it throws');
    }

    public function testAUseCasesDataAreReadonly(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('/^App\\\\Application\\\\[^\\\\]+\\\\Data(\\\\|$)/', true))
            ->should()
            ->beReadonly()
            ->because('a command and the values between steps are values: a step makes a new one, never changes one');
    }
}
