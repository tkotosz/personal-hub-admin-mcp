<?php

declare(strict_types=1);

use App\Tests\Application\ActivityStatisticsContext;
use App\Tests\Application\AddBillContext;
use App\Tests\Application\AddCouponContext;
use App\Tests\Application\AddFilterRuleContext;
use App\Tests\Application\AddItemContext;
use App\Tests\Application\AddItemNoteContext;
use App\Tests\Application\AddLapContext;
use App\Tests\Application\AddPurchaseContext;
use App\Tests\Application\AddToKitContext;
use App\Tests\Application\AnimeContext;
use App\Tests\Application\AnswerReviewContext;
use App\Tests\Application\AskOwnerContext;
use App\Tests\Application\AssignBillContext;
use App\Tests\Application\AttachFileContext;
use App\Tests\Application\BillsContext;
use App\Tests\Application\BrowseFilesContext;
use App\Tests\Application\CallerContext;
use App\Tests\Application\CancelReminderContext;
use App\Tests\Application\ChangeLapContext;
use App\Tests\Application\ChangeMemoryContext;
use App\Tests\Application\ChangeRecurringAmountContext;
use App\Tests\Application\ChangeTripPlanPlacesContext;
use App\Tests\Application\ChooseTripPlanVersionContext;
use App\Tests\Application\CompleteReminderContext;
use App\Tests\Application\CorrectBillContext;
use App\Tests\Application\CouponsContext;
use App\Tests\Application\CreateMemoryContext;
use App\Tests\Application\DeleteMemoryContext;
use App\Tests\Application\DiscardDraftStatementContext;
use App\Tests\Application\DraftStatementContext;
use App\Tests\Application\DrawTripPlanDayContext;
use App\Tests\Application\DryRunProposalContext;
use App\Tests\Application\EndShareContext;
use App\Tests\Application\ExampleContext;
use App\Tests\Application\FilterRulesContext;
use App\Tests\Application\FindAnimeContext;
use App\Tests\Application\FindFoodsContext;
use App\Tests\Application\FindItemsContext;
use App\Tests\Application\FindMediaContext;
use App\Tests\Application\FindOnMapContext;
use App\Tests\Application\FindPhotosContext;
use App\Tests\Application\FindRouteContext;
use App\Tests\Application\FoodContext;
use App\Tests\Application\GetAgendaContext;
use App\Tests\Application\GetBillContext;
use App\Tests\Application\GetBillCostsContext;
use App\Tests\Application\GetBillingMonthContext;
use App\Tests\Application\GetFoodDaysContext;
use App\Tests\Application\GetHubStatusContext;
use App\Tests\Application\GetItemContext;
use App\Tests\Application\GetPhotoContext;
use App\Tests\Application\GetRuleContext;
use App\Tests\Application\GetRuleRunContext;
use App\Tests\Application\GetSleepAndHeartContext;
use App\Tests\Application\GetSpendingContext;
use App\Tests\Application\GetStatementContext;
use App\Tests\Application\GetUploadUrlContext;
use App\Tests\Application\GetWeatherContext;
use App\Tests\Application\GetWeightContext;
use App\Tests\Application\InventoryContext;
use App\Tests\Application\LinksContext;
use App\Tests\Application\ListBillsContext;
use App\Tests\Application\ListCouponsContext;
use App\Tests\Application\ListItemCategoriesContext;
use App\Tests\Application\ListKitsContext;
use App\Tests\Application\ListLakesContext;
use App\Tests\Application\ListMemoriesContext;
use App\Tests\Application\ListMemoryChangesContext;
use App\Tests\Application\ListOrdersContext;
use App\Tests\Application\ListQuestionsContext;
use App\Tests\Application\ListRulePartsContext;
use App\Tests\Application\ListRulesContext;
use App\Tests\Application\ListSourceItemsContext;
use App\Tests\Application\ListSpotsContext;
use App\Tests\Application\ListStatementsContext;
use App\Tests\Application\ListTrailsContext;
use App\Tests\Application\ListTripYearContext;
use App\Tests\Application\LoadMindContext;
use App\Tests\Application\MakeAnimeDeckContext;
use App\Tests\Application\MarkItemGoneContext;
use App\Tests\Application\MarkStatementPaidContext;
use App\Tests\Application\MarkStatementSentContext;
use App\Tests\Application\MediaContext;
use App\Tests\Application\MergeSpotsContext;
use App\Tests\Application\MoveFileContext;
use App\Tests\Application\PhotosContext;
use App\Tests\Application\PlanTripContext;
use App\Tests\Application\QuestionsContext;
use App\Tests\Application\ReadMemoryContext;
use App\Tests\Application\ReadSkillContext;
use App\Tests\Application\ReadTripPlanContext;
use App\Tests\Application\RememberContext;
use App\Tests\Application\RemoveFilterRuleContext;
use App\Tests\Application\RemoveItemEntryContext;
use App\Tests\Application\RemoveMealContext;
use App\Tests\Application\ReviewPileContext;
use App\Tests\Application\ReviseStatementContext;
use App\Tests\Application\RulesContext;
use App\Tests\Application\SaveFoodContext;
use App\Tests\Application\SaveGuidanceContext;
use App\Tests\Application\SaveKitContext;
use App\Tests\Application\SaveLakeContext;
use App\Tests\Application\SaveMealContext;
use App\Tests\Application\SaveMediaContext;
use App\Tests\Application\SaveRuleContext;
use App\Tests\Application\SaveSpotContext;
use App\Tests\Application\SaveTripPlanDayContext;
use App\Tests\Application\SaveUsualMealContext;
use App\Tests\Application\SearchContext;
use App\Tests\Application\SetReminderContext;
use App\Tests\Application\SetSpotRouteContext;
use App\Tests\Application\SharePageContext;
use App\Tests\Application\ShareStatementContext;
use App\Tests\Application\SnoozeReminderContext;
use App\Tests\Application\SpotsContext;
use App\Tests\Application\SpotsNearContext;
use App\Tests\Application\SwitchRuleContext;
use App\Tests\Application\TickTripTodoContext;
use App\Tests\Application\TripsContext;
use App\Tests\Application\TryRuleContext;
use App\Tests\Application\UndoMemoryChangeContext;
use App\Tests\Application\UpdateItemContext;
use App\Tests\Application\UpdateReminderContext;
use App\Tests\Application\UpdateSpotContext;
use App\Tests\Application\UseCouponContext;
use App\Tests\Application\VoidStatementContext;
use App\Tests\Application\VoteOnMemoriesContext;
use App\Tests\Application\WithdrawQuestionContext;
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
            BillsContext::class,
            InventoryContext::class,
            CallerContext::class,
            SearchContext::class,
            ActivityStatisticsContext::class,
            GetSpendingContext::class,
            GetAgendaContext::class,
            SetReminderContext::class,
            CompleteReminderContext::class,
            SnoozeReminderContext::class,
            UpdateReminderContext::class,
            CancelReminderContext::class,
            GetUploadUrlContext::class,
            MoveFileContext::class,
            AttachFileContext::class,
            MediaContext::class,
            FindMediaContext::class,
            SaveMediaContext::class,
            DeleteMemoryContext::class,
            RulesContext::class,
            QuestionsContext::class,
            AskOwnerContext::class,
            ListQuestionsContext::class,
            WithdrawQuestionContext::class,
            ListRulesContext::class,
            GetRuleContext::class,
            GetRuleRunContext::class,
            ListRulePartsContext::class,
            TryRuleContext::class,
            SaveRuleContext::class,
            SwitchRuleContext::class,
            BrowseFilesContext::class,
            ListSourceItemsContext::class,
            GetHubStatusContext::class,
            VoteOnMemoriesContext::class,
            ListMemoriesContext::class,
            ListMemoryChangesContext::class,
            ReadMemoryContext::class,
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
            CouponsContext::class,
            AddCouponContext::class,
            ListCouponsContext::class,
            UseCouponContext::class,
            GetBillingMonthContext::class,
            ListBillsContext::class,
            GetBillContext::class,
            ListStatementsContext::class,
            GetStatementContext::class,
            GetBillCostsContext::class,
            AddBillContext::class,
            AssignBillContext::class,
            CorrectBillContext::class,
            DraftStatementContext::class,
            ReviseStatementContext::class,
            DiscardDraftStatementContext::class,
            MarkStatementSentContext::class,
            ShareStatementContext::class,
            LinksContext::class,
            SharePageContext::class,
            EndShareContext::class,
            MarkStatementPaidContext::class,
            VoidStatementContext::class,
            ChangeRecurringAmountContext::class,
            FindItemsContext::class,
            GetItemContext::class,
            ListItemCategoriesContext::class,
            ListOrdersContext::class,
            AddPurchaseContext::class,
            AddItemContext::class,
            UpdateItemContext::class,
            MarkItemGoneContext::class,
            AddItemNoteContext::class,
            RemoveItemEntryContext::class,
            ListKitsContext::class,
            SaveKitContext::class,
            AddToKitContext::class,
            TripsContext::class,
            ListTripYearContext::class,
            ListTrailsContext::class,
            ReadTripPlanContext::class,
            PlanTripContext::class,
            SaveTripPlanDayContext::class,
            DrawTripPlanDayContext::class,
            ChangeTripPlanPlacesContext::class,
            TickTripTodoContext::class,
            ChooseTripPlanVersionContext::class,
            ListLakesContext::class,
            SaveLakeContext::class,
            AddLapContext::class,
            ChangeLapContext::class,
            PhotosContext::class,
            AnimeContext::class,
            FindAnimeContext::class,
            MakeAnimeDeckContext::class,
            SpotsContext::class,
            FindOnMapContext::class,
            SaveSpotContext::class,
            ListSpotsContext::class,
            UpdateSpotContext::class,
            MergeSpotsContext::class,
            FindRouteContext::class,
            SetSpotRouteContext::class,
            SpotsNearContext::class,
            FindPhotosContext::class,
            GetPhotoContext::class,
            GetWeightContext::class,
            FoodContext::class,
            GetFoodDaysContext::class,
            FindFoodsContext::class,
            SaveFoodContext::class,
            SaveUsualMealContext::class,
            SaveMealContext::class,
            RemoveMealContext::class,
            GetSleepAndHeartContext::class,
            GetWeatherContext::class,
            LoadMindContext::class,
            ReadSkillContext::class,
            SaveGuidanceContext::class,
        ),
    ),
);
