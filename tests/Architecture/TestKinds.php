<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Infrastructure\InMemoryGateway;
use App\Tests\Application\ExampleContext;
use App\Tests\TestContainer;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use RuntimeException;
use Turnout\Pipelines;

/**
 * Each kind of test keeps to what it proves (README "Testing"), checked by PHPStan (phpat;
 * registered in phpstan.dist.neon). Like the layers, the application tests may use only what is
 * listed: a package or a class of PHP's that isn't listed fails, on purpose (add it here when a
 * context needs it).
 */
final class TestKinds
{
    public function testTheApplicationTestsRunTheUseCasesOnly(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Tests\Application'))
            // its hook runs before the suite, when there is no scenario's container to be given from
            ->excluding(Selector::classname(ExampleContext::class))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::classname(InMemoryGateway::class),
                Selector::inNamespace('App\Application'),
                // the contexts, the state they share, and helpers; services come as typed parameters
                Selector::AllOf(
                    Selector::inNamespace('App\Tests'),
                    Selector::Not(Selector::classname(TestContainer::class)),
                ),
                Selector::inNamespace('Behat'),
                // checks: PHPUnit's assertions fail outside its runner
                Selector::inNamespace('Webmozart\Assert'),
                // the use cases run as the kernel runs them, their results and domain errors
                Selector::classname(Pipelines::class),
                Selector::inNamespace('Turnout\Pipeline'),
                // PHP's own a step needs: a setup that went wrong, a moment a scenario names, a use
                // case handed along as a closure
                Selector::classname(RuntimeException::class),
                Selector::classname(DateTimeImmutable::class),
                Selector::classname(DateTimeZone::class),
                Selector::classname(Closure::class),
            )
            ->because('a business rule is tested on the use cases, in its own words: no way in, no adapter, '
                . 'no container lookup');
    }

    public function testThePortTestsSetUpNoData(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Tests\Ports'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\Infrastructure'))
            ->because('a port test runs its way in on a stand-in for the use case: it checks the translation, '
                . 'not what the use case gives');
    }

    public function testNoTestBuildsOnAnother(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Tests'))
            ->shouldNot()
            ->extend()
            ->classes(Selector::inNamespace('App\Tests'))
            ->because('no base test or base context: the same cases run over each adapter through a data '
                . 'provider, shared steps live in a shared context, helpers are classes of their own');
    }
}
