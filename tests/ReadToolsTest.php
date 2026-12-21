<?php
declare(strict_types=1);

namespace App\Tests;

use App\Gateway;
use App\ToolError;
use App\Tools\ActivityStatistics;
use App\Tools\GetSpending;
use App\Tools\Search;
use PHPUnit\Framework\TestCase;

final class ReadToolsTest extends TestCase
{
    public function testSearchReturnsRankedCardsAndPassesFilters(): void
    {
        $expected = ['nodes' => [['service' => 'files', 'documentId' => 'f-1']], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 1];
        $gateway = new FakeGateway(['search' => $expected]);
        self::assertSame($expected, (new Search())->run($gateway, ['query' => 'invoice', 'services' => ['files'], 'first' => 10]));
        self::assertSame('Search', $gateway->operation);
        self::assertSame(['query' => 'invoice', 'services' => ['files'], 'first' => 10], $gateway->variables);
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
        self::assertSame(['activityTotals' => $rows], (new ActivityStatistics())->run($gateway, ['groupBy' => 'YEAR', 'sport' => 'cycling']));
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
        self::assertSame(['itemSpending' => $rows], (new GetSpending())->run($gateway, ['groupBy' => 'CATEGORY', 'from' => '2026-01-01']));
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
