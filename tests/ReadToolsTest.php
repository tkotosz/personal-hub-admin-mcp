<?php
declare(strict_types=1);

namespace App\Tests;

use App\Gateway;
use App\ToolError;
use App\Tools\ActivityStatistics;
use App\Tools\GetSpending;
use App\Tools\GetAgenda;
use App\Tools\SetReminder;
use App\Tools\CompleteReminder;
use App\Tools\SnoozeReminder;
use App\Tools\Search;
use PHPUnit\Framework\TestCase;

final class ReadToolsTest extends TestCase
{

    public function testAgendaValidatesLocalDateRangeAndReturnsPage(): void
    {
        $agenda = ['nodes' => [], 'totalCount' => 0, 'pageInfo' => ['endCursor' => null, 'hasNextPage' => false]];
        $gateway = new FakeGateway(['automationAgenda' => $agenda]);
        self::assertSame(['from'=>'2026-12-21','to'=>'2026-12-28','zone'=>'Europe/Budapest'] + $agenda, (new GetAgenda('Europe/Budapest'))->run($gateway, ['from' => '2026-12-21', 'to' => '2026-12-28', 'first' => 20]));
        self::assertSame('GetAgenda', $gateway->operation);
        self::assertSame(['from' => '2026-12-21', 'to' => '2026-12-28', 'first' => 20, 'after' => null], $gateway->variables);
    }

    public function testAgendaRejectsBadZoneRangeAndDate(): void
    {
        $tool = new GetAgenda('Europe/Budapest');
        foreach ([['from' => '2026-02-30', 'to' => '2026-03-01'], ['from' => '2026-03-02', 'to' => '2026-03-01'], ['from' => '2026-01-01', 'to' => '2027-01-03']] as $arguments) {
            try { $tool->run(new FakeGateway([]), $arguments); self::fail('Bad range should be rejected.'); }
            catch (ToolError $error) { self::assertSame('invalid_input', $error->kind); }
        }
        $this->expectException(\InvalidArgumentException::class);
        new GetAgenda('Mars/Olympus');
    }

    public function testSetReminderUsesConfiguredZoneAndStableKey(): void
    {
        $reminder = ['id' => 'r1', 'title' => 'Dentist', 'occurrence' => 'o1'];
        $gateway = new FakeGateway(['createAutomationReminder' => ['reminder' => $reminder, 'userErrors' => []]]);
        self::assertSame(['reminder' => $reminder], (new SetReminder('Europe/Budapest'))->run($gateway, ['title' => ' Dentist ', 'date' => '2027-01-15', 'time' => '09:30', 'key' => 'dentist-appointment']));
        self::assertSame('SetReminder', $gateway->operation);
        self::assertSame(['definition' => ['title' => 'Dentist', 'date' => '2027-01-15', 'zone' => 'Europe/Budapest', 'time' => '09:30'], 'key' => 'dentist-appointment'], $gateway->variables);
    }

    public function testCompleteReminderRequiresCurrentOccurrenceAndMapsStaleToken(): void
    {
        $gateway = new FakeGateway(['doneAutomationReminder' => ['reminder' => null, 'userErrors' => [['code' => 'INVALID_REMINDER', 'path'=>['occurrence']]]]]);
        try {
            (new CompleteReminder('Europe/Budapest'))->run($gateway, ['id' => 'r1', 'occurrence' => 'old']);
            self::fail('Stale token should be refused.');
        } catch (ToolError $error) {
            self::assertSame('conflict', $error->kind);
            self::assertStringContainsString('current occurrence token', $error->getMessage());
        }
        self::assertSame(['id' => 'r1', 'occurrence' => 'old'], $gateway->variables);
    }

    public function testSnoozeRequiresExplicitOffsetAndSendsNormalizedInstant(): void
    {
        $reminder = ['id' => 'r1', 'snoozedUntil' => '2027-03-15T10:00:00+00:00'];
        $gateway = new FakeGateway(['snoozeAutomationReminder' => ['reminder' => $reminder, 'userErrors' => []]]);
        self::assertSame(['reminder' => $reminder], (new SnoozeReminder('Europe/Budapest'))->run($gateway, ['id' => 'r1', 'occurrence' => 'o1', 'until' => '2027-03-15T10:00:00Z']));
        self::assertSame(['id' => 'r1', 'occurrence' => 'o1', 'until' => '2027-03-15T10:00:00+00:00'], $gateway->variables);
        try {
            (new SnoozeReminder('Europe/Budapest'))->run(new FakeGateway([]), ['id' => 'r1', 'occurrence' => 'o1', 'until' => '2027-03-15T10:00:00']);
            self::fail('Offset-free datetime should be rejected.');
        } catch (ToolError $error) { self::assertSame('invalid_input', $error->kind); }
    }

    public function testSearchReturnsRankedCardsAndPassesFilters(): void
    {
        $expected = ['nodes' => [['service' => 'files', 'type' => 'file', 'documentId' => 'f-1', 'title' => 'Invoice', 'titleParts' => [['text' => 'Invoice', 'match' => true]], 'snippet' => [], 'link' => '/files/1', 'date' => null]], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 1];
        $gateway = new FakeGateway(['search' => $expected]);
        self::assertSame($expected, (new Search())->run($gateway, ['query' => 'invoice', 'services' => ['files'], 'first' => 10]));
        self::assertSame('Search', $gateway->operation);
        self::assertSame(['query' => 'invoice', 'services' => ['files'], 'first' => 10], $gateway->variables);
    }


    public function testSearchDeduplicatesAndDropsUnsafeAdminLinks(): void
    {
        $card = ['service' => 'files', 'type' => 'file', 'documentId' => 'f-2', 'title' => 'Invoice', 'titleParts' => [], 'snippet' => [], 'link' => '//evil.example/path', 'date' => null];
        $gateway = new FakeGateway(['search' => ['nodes' => [$card, $card, [...$card, 'documentId' => 'f-3', 'link' => "/ok\\\r\nHeader: x"]], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 3]]);
        $result = (new Search())->run($gateway, ['query' => 'invoice']);
        self::assertCount(2, $result['nodes']);
        self::assertNull($result['nodes'][0]['link']);
        self::assertNull($result['nodes'][1]['link']);
    }

    public function testSearchRejectsBlankQueryAndInvalidPageSize(): void
    {
        $tool = new Search();
        try {
            $tool->run(new FakeGateway([]), ['query' => '   ']);
            self::fail('Blank search should be rejected.');
        } catch (ToolError $error) {
            self::assertSame('invalid_input', $error->kind);
        }
        try {
            $tool->run(new FakeGateway([]), ['query' => 'bike', 'first' => 51]);
            self::fail('Oversized page should be rejected.');
        } catch (ToolError $error) {
            self::assertSame('invalid_input', $error->kind);
        }
    }

    public function testActivityStatisticsUsesTotalsOperationAndPreservesUnits(): void
    {
        $rows = [['key' => '2026', 'count' => 3, 'distanceMeters' => 12000, 'durationSeconds' => 3600, 'elevationGainMeters' => 100]];
        $gateway = new FakeGateway(['activityTotals' => $rows]);
        self::assertSame(['filters' => ['groupBy' => 'YEAR', 'from' => null, 'to' => null, 'sport' => 'cycling'], 'units' => ['distance' => 'meters', 'duration' => 'seconds', 'elevationGain' => 'meters', 'periodTimeZone' => 'UTC'], 'activityTotals' => $rows], (new ActivityStatistics())->run($gateway, ['groupBy' => 'YEAR', 'sport' => 'cycling']));
        self::assertSame('ActivityStatistics', $gateway->operation);
        self::assertSame(['groupBy' => 'YEAR', 'sport' => 'cycling'], $gateway->variables);
    }

    public function testActivityStatisticsRejectsUnsupportedGrouping(): void
    {
        try {
            (new ActivityStatistics())->run(new FakeGateway([]), ['groupBy' => 'DAY']);
            self::fail('Unsupported grouping should be rejected.');
        } catch (ToolError $error) {
            self::assertSame('invalid_input', $error->kind);
        }
    }

    public function testSpendingKeepsCurrencyTotalsSeparate(): void
    {
        $rows = [['category' => ['name' => 'Gear'], 'year' => null, 'itemCount' => 2, 'totals' => [['amount' => '120.00', 'currency' => 'EUR'], ['amount' => '1000.00', 'currency' => 'HUF']]]];
        $gateway = new FakeGateway(['itemSpending' => $rows]);
        self::assertSame(['filters' => ['groupBy' => 'CATEGORY', 'from' => '2026-01-01', 'to' => null], 'currencyPolicy' => 'separate; no conversion; item prices less refunds; shipping excluded', 'itemSpending' => $rows], (new GetSpending())->run($gateway, ['groupBy' => 'CATEGORY', 'from' => '2026-01-01']));
        self::assertSame('GetSpending', $gateway->operation);
    }

    public function testSpendingRejectsInvalidDate(): void
    {
        try {
            (new GetSpending())->run(new FakeGateway([]), ['groupBy' => 'YEAR', 'from' => '2026-02-30']);
            self::fail('Invalid date should be rejected.');
        } catch (ToolError $error) {
            self::assertSame('invalid_input', $error->kind);
        }
    }
}

final class FakeGateway implements Gateway
{
    public ?string $operation = null;
    public array $variables = [];
    public function __construct(private readonly array $response) {}
    public function execute(string $operation, array $variables): array
    {
        $this->operation = $operation;
        $this->variables = $variables;
        return $this->response;
    }
}
