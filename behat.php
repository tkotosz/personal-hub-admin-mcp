<?php

declare(strict_types=1);

use App\Tests\Application\ActivityStatisticsContext;
use App\Tests\Application\AddFilterRuleContext;
use App\Tests\Application\AnswerReviewContext;
use App\Tests\Application\ChangeMemoryContext;
use App\Tests\Application\CompleteReminderContext;
use App\Tests\Application\CreateMemoryContext;
use App\Tests\Application\DryRunProposalContext;
use App\Tests\Application\ExampleContext;
use App\Tests\Application\FilterRulesContext;
use App\Tests\Application\GetAgendaContext;
use App\Tests\Application\GetContextContext;
use App\Tests\Application\GetSpendingContext;
use App\Tests\Application\RememberContext;
use App\Tests\Application\RemoveFilterRuleContext;
use App\Tests\Application\ReviewPileContext;
use App\Tests\Application\SearchContext;
use App\Tests\Application\SetReminderContext;
use App\Tests\Application\SnoozeReminderContext;
use App\Tests\Application\UndoMemoryChangeContext;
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
            SearchContext::class,
            ActivityStatisticsContext::class,
            GetSpendingContext::class,
            GetAgendaContext::class,
            SetReminderContext::class,
            CompleteReminderContext::class,
            SnoozeReminderContext::class,
            GetContextContext::class,
            RememberContext::class,
            CreateMemoryContext::class,
            ChangeMemoryContext::class,
            UndoMemoryChangeContext::class,
            ReviewPileContext::class,
            AnswerReviewContext::class,
            FilterRulesContext::class,
            AddFilterRuleContext::class,
            RemoveFilterRuleContext::class,
            DryRunProposalContext::class,
        ),
    ),
);
