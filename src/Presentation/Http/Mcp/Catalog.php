<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Infrastructure\Operations;
use RuntimeException;

final readonly class Catalog
{
    public function __construct(private Operations $operations)
    {
    }

    /** @return array<string, Tool> */
    public static function tools(): array
    {
        $tools = [
            new Tools\LoadMind(), new Tools\ReadSkill(), new Tools\SaveGuidance(),
            new Tools\Search(), new Tools\ActivityStatistics(), new Tools\GetSpending(),
            new Tools\GetAgenda(), new Tools\SetReminder(), new Tools\CompleteReminder(), new Tools\SnoozeReminder(),
            new Tools\UpdateReminder(), new Tools\CancelReminder(),
            new Tools\ListMemories(), new Tools\ReadMemory(),
            new Tools\Remember(), new Tools\CreateMemory(), new Tools\ChangeMemory(), new Tools\DeleteMemory(),
            new Tools\VoteOnMemories(),
            new Tools\ListMemoryChanges(), new Tools\UndoMemoryChange(),
            new Tools\ReviewPile(), new Tools\AnswerReview(), new Tools\FilterRules(),
            new Tools\AddFilterRule(), new Tools\RemoveFilterRule(), new Tools\DryRunProposal(),
            new Tools\AddCoupon(), new Tools\ListCoupons(), new Tools\UseCoupon(),
            new Tools\GetBillingMonth(), new Tools\ListBills(), new Tools\GetBill(),
            new Tools\ListStatements(), new Tools\GetStatement(), new Tools\GetBillCosts(),
            new Tools\AddBill(), new Tools\AssignBill(), new Tools\CorrectBill(),
            new Tools\DraftStatement(), new Tools\ReviseStatement(), new Tools\DiscardDraftStatement(),
            new Tools\MarkStatementSent(), new Tools\ShareStatement(), new Tools\MarkStatementPaid(),
            new Tools\VoidStatement(), new Tools\ChangeRecurringAmount(),
            new Tools\FindItems(), new Tools\GetItem(), new Tools\ListItemCategories(), new Tools\ListOrders(),
            new Tools\AddPurchase(), new Tools\AddItem(), new Tools\UpdateItem(), new Tools\MarkItemGone(),
            new Tools\AddItemNote(), new Tools\RemoveItemEntry(),
            new Tools\ListKits(), new Tools\SaveKit(), new Tools\AddToKit(),
            new Tools\GetUploadUrl(), new Tools\MoveFile(), new Tools\AttachFile(),
            new Tools\SharePage(), new Tools\EndShare(),
            new Tools\FindMedia(), new Tools\SaveMedia(), new Tools\FindAnime(), new Tools\MakeAnimeDeck(),
            new Tools\FindOnMap(), new Tools\SaveSpot(), new Tools\ListSpots(), new Tools\UpdateSpot(),
            new Tools\MergeSpots(), new Tools\FindRoute(), new Tools\SetSpotRoute(), new Tools\SpotsNear(),
            new Tools\ListTripYear(), new Tools\ListTrails(), new Tools\ReadTripPlan(), new Tools\PlanTrip(),
            new Tools\SaveTripPlanDay(), new Tools\DrawTripPlanDay(), new Tools\ChangeTripPlanPlaces(),
            new Tools\TickTripTodo(),
            new Tools\ChooseTripPlanVersion(),
            new Tools\ListLakes(), new Tools\SaveLake(), new Tools\AddLap(), new Tools\ChangeLap(),
            new Tools\FindPhotos(), new Tools\GetPhoto(), new Tools\GetWeight(),
            new Tools\GetSleepAndHeart(), new Tools\GetWeather(),
            new Tools\GetFoodDays(), new Tools\FindFoods(), new Tools\SaveFood(), new Tools\SaveUsualMeal(),
            new Tools\SaveMeal(), new Tools\RemoveMeal(),
            new Tools\ListRules(), new Tools\GetRule(), new Tools\GetRuleRun(), new Tools\ListRuleParts(),
            new Tools\TryRule(), new Tools\SaveRule(), new Tools\SwitchRule(),
            new Tools\AskOwner(), new Tools\ListQuestions(), new Tools\WithdrawQuestion(),
            new Tools\BrowseFiles(), new Tools\ListSourceItems(), new Tools\GetHubStatus(),
        ];
        $byName = [];
        foreach ($tools as $tool) {
            $byName[$tool->name()] = $tool;
        }
        return $byName;
    }

    public static function document(Tool $tool): string
    {
        return Operations::document($tool->operation());
    }

    public static function id(Tool $tool): string
    {
        return 'sha256:' . hash('sha256', self::document($tool));
    }

    /**
     * Every operation of a tool, its own first: its documents by their IDs.
     *
     * @return array<string, string>
     */
    public static function documents(Tool $tool): array
    {
        $names = $tool instanceof MoreOperations ? [$tool->operation(),
            ...$tool->moreOperations()] : [$tool->operation()];
        $documents = [];
        foreach ($names as $name) {
            $document = Operations::document($name);
            $documents['sha256:' . hash('sha256', $document)] = $document;
        }
        return $documents;
    }

    /** @return non-empty-array<string, Tool> */
    public function enabled(): array
    {
        $documents = $this->operations->documents();
        $enabled = array_filter(self::tools(), static fn(Tool $tool) => isset($documents[self::id($tool)]));
        $known = [];
        foreach ($enabled as $tool) {
            $known += self::documents($tool);
        }
        // a tool needs every operation it calls registered, and every registered one belongs to a tool
        if ($enabled === [] || array_diff_key($known, $documents) !== [] || count($known) !== count($documents)) {
            throw new RuntimeException('Manifest mismatch');
        }
        return $enabled;
    }
}
