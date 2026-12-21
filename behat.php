<?php

declare(strict_types=1);

use App\Tests\Application\ExampleContext;
use App\Tests\Application\VisitContext;
use App\Tests\Application\VisitsContext;
use App\Tests\Application\VisitsOfContext;
use App\Tests\TestContainer;
use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;

// The application tests: the scenarios of features/ (one feature per use case), in the business's
// words, run through the use cases on the application's own container with the in-memory adapters
// (TestContainer, made anew for each scenario). Behat gives each context, and each step, the
// services they name by type (`autowire`). Every context is listed here: the shared ones first
// (ExampleContext labels the example runs, TURNOUT_EXAMPLES=1 vendor/bin/behat), then one per use
// case. The ways in are tested with PHPUnit (tests/Ports/).
return new Config()->withProfile(
    new Profile('default')->withSuite(
        new Suite('application', [
            'services' => TestContainer::class . '::create',
            'autowire' => true,
        ])->withContexts(
            ExampleContext::class,
            VisitsContext::class,
            VisitContext::class,
            VisitsOfContext::class,
        ),
    ),
);
