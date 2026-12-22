<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use BackedEnum;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Psr\Clock\ClockInterface;
use RuntimeException;
use SensitiveParameter;
use Throwable;
use Turnout\Pipeline\DomainError;
use Uri\WhatWg\Url;

/**
 * The layers keep to themselves, checked by PHPStan (phpat; registered in phpstan.dist.neon).
 * The domain, the application and the adapters may use only what is listed for them: a package
 * or a class of PHP's that isn't listed fails, on purpose (add it here when a layer needs it).
 * `Safe\` (thecodingmachine/safe) is PHP's own functions throwing instead of returning false.
 * The two ways in, HTTP and the console, don't use each other.
 */
final class Layers
{
    public function testTheDomainUsesOnlyItself(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Domain'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('Tkotosz\NoThrow'),
                Selector::classname(RuntimeException::class),
                Selector::classname(BackedEnum::class),
                // a value that can't be made (InvalidName) is a domain error, as the pipeline knows them
                Selector::classname(DomainError::class),
                // a web address read as browsers read it, PHP's own
                Selector::classname(Url::class),
            )
            ->because('the domain is what the other layers build on');
    }

    public function testTheApplicationUsesOnlyTheDomainAndThePipeline(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Application'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Application'),
                Selector::inNamespace("Safe"),
                Selector::classname(DateTimeImmutable::class),
                Selector::classname(DateTimeZone::class),
                Selector::classname(ClockInterface::class),
                Selector::inNamespace('Turnout\Pipeline'),
                Selector::inNamespace('Tkotosz\NoThrow'),
                // a read model's store can be down, as the domain's
                Selector::classname(RuntimeException::class),
            )
            ->because('a use case takes a command and gives a domain result; it knows no way in, no adapter');
    }

    public function testTheAdaptersUseOnlyTheDomain(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Infrastructure'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Infrastructure'),
                Selector::inNamespace("Firebase\JWT"),
                Selector::inNamespace('CloudEvents'),
                Selector::inNamespace('Tkotosz\CloudEventsOutbox'),
                Selector::classname(Closure::class),
                Selector::inNamespace("Symfony\Contracts\HttpClient"),
                Selector::classname(InvalidArgumentException::class),
                Selector::classname(SensitiveParameter::class),
                Selector::classname(Throwable::class),
                Selector::inNamespace('Safe'),
                Selector::classname(RuntimeException::class),
            )
            ->because('an adapter implements a domain interface or a read model; the container picks it');
    }

    public function testTheHttpWayInKnowsNothingOfTheConsole(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Presentation\Http'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Symfony\Component\Console'),
                Selector::inNamespace('Turnout\Console'),
                Selector::inNamespace('App\Presentation\Cli'),
            )
            ->because('each way in stands on its own');
    }

    public function testTheConsoleWayInKnowsNothingOfHttp(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Presentation\Cli'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Psr\Http'),
                Selector::inNamespace('Turnout\Http'),
                Selector::inNamespace('App\Presentation\Http'),
            )
            ->because('each way in stands on its own');
    }
}
