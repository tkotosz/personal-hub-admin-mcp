<?php
declare(strict_types=1);

namespace App\Tests;

use App\Gateway;
use App\ToolError;
use App\Tools\GetContext;
use App\Tools\Remember;
use GraphQL\Language\Parser;
use GraphQL\Utils\BuildSchema;
use GraphQL\Validator\DocumentValidator;
use PHPUnit\Framework\TestCase;

final class BrainToolsTest extends TestCase
{
    private const string MEMORY = 'owner/aaaaaaaa-0000-0000-0000-000000000001';
    private const string PLACE = 'owner/bbbbbbbb-0000-0000-0000-000000000002';
    private const string CLAUDE = 'claude/cccccccc-0000-0000-0000-000000000003';

    public function testDocumentsValidateAgainstBrainFixture(): void
    {
        $schema = BuildSchema::build(
            file_get_contents(__DIR__.'/fixtures/admin.graphql')."\n".
            file_get_contents(__DIR__.'/fixtures/brain.graphql'),
        );
        foreach ([new GetContext(), new Remember()] as $tool) {
            $document = file_get_contents(dirname(__DIR__).'/operations/'.$tool->operation().'.graphql');
            $parsed = Parser::parse($document);
            self::assertSame($tool->operation(), $parsed->definitions[0]->name->value);
            self::assertSame([], DocumentValidator::validate($schema, $parsed));
        }
    }

    public function testContextReturnsAnExplicitOwnerPlaceAndOmitsUnrequestedData(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::once())->method('execute')->with('GetContext', ['id' => self::MEMORY])
            ->willReturn(['brainMemory' => $this->memory([
                'happenedIn' => ['id' => self::PLACE, 'kind' => 'PLACE', 'deleted' => false, 'title' => 'unsolicited'],
                'notes' => [['text' => 'unsolicited']],
                'references' => [['address' => 'https://example.test/unsolicited']],
            ])]);

        self::assertSame([
            'memoryId' => self::MEMORY,
            'kind' => 'TOPIC',
            'title' => 'Fixture bicycle',
            'happenedFrom' => null,
            'happenedTo' => null,
            'happenedIn' => ['memoryId' => self::PLACE, 'kind' => 'PLACE'],
        ], (new GetContext())->run($gateway, ['memoryId' => self::MEMORY]));
    }

    public function testContextOmitsCrossMindAndDeletedPlacePointers(): void
    {
        foreach ([
            ['id' => self::CLAUDE, 'kind' => 'PLACE', 'deleted' => false],
            ['id' => self::PLACE, 'kind' => 'PLACE', 'deleted' => true],
        ] as $place) {
            $gateway = $this->createStub(Gateway::class);
            $gateway->method('execute')->willReturn(['brainMemory' => $this->memory(['happenedIn' => $place])]);
            self::assertNull((new GetContext())->run($gateway, ['memoryId' => self::MEMORY])['happenedIn']);
        }
    }

    public function testContextChecksGatewayOwnerAndActiveRecord(): void
    {
        foreach ([
            [$this->memory(['mind' => 'CLAUDE']), 'unavailable'],
            [$this->memory(['id' => self::PLACE]), 'unavailable'],
            [$this->memory(['deletedAt' => '2026-12-21T00:00:00Z']), 'not_found'],
            [null, 'not_found'],
        ] as [$response, $kind]) {
            $gateway = $this->createStub(Gateway::class);
            $gateway->method('execute')->willReturn(['brainMemory' => $response]);
            try {
                (new GetContext())->run($gateway, ['memoryId' => self::MEMORY]);
                self::fail('Unexpected Brain context result.');
            } catch (ToolError $error) {
                self::assertSame($kind, $error->kind);
            }
        }
    }

    public function testToolsRejectPrivateOrAmbiguousTargetsBeforeCallingTheGateway(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::never())->method('execute');
        foreach ([new GetContext(), new Remember()] as $tool) {
            foreach ([self::CLAUDE, 'Bicycle', 'owner/not-an-id'] as $id) {
                try {
                    $tool->run($gateway, ['memoryId' => $id, 'text' => 'Fixture note']);
                    self::fail('Unexpected target accepted.');
                } catch (ToolError $error) {
                    self::assertSame('invalid_input', $error->kind);
                }
            }
        }
    }

    public function testRememberSendsOneNoteAndReturnsOnlyTheReceipt(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::once())->method('execute')->with('Remember', [
            'input' => ['memoryId' => self::MEMORY, 'text' => "  Fixture note.\n", 'context' => 'Admin MCP'],
        ])->willReturn(['addBrainNote' => ['actionId' => 'action-1', 'userErrors' => []]]);

        self::assertSame(['memoryId' => self::MEMORY, 'actionId' => 'action-1'],
            (new Remember())->run($gateway, ['memoryId' => self::MEMORY, 'text' => "  Fixture note.\n"]));
    }

    public function testRememberRejectsBlankOrOversizedText(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::never())->method('execute');
        foreach (["\n\u{00a0}", str_repeat('í', 4001)] as $text) {
            try {
                (new Remember())->run($gateway, ['memoryId' => self::MEMORY, 'text' => $text]);
                self::fail('Unexpected note accepted.');
            } catch (ToolError $error) {
                self::assertSame('invalid_input', $error->kind);
            }
        }
    }

    public function testRememberReportsAmbiguousWriteWithoutRetrying(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::once())->method('execute')->willThrowException(new ToolError('uncertain', 'Internal value'));
        try {
            (new Remember())->run($gateway, ['memoryId' => self::MEMORY, 'text' => 'Fixture note']);
            self::fail('Unexpected write confirmation.');
        } catch (ToolError $error) {
            self::assertSame('uncertain', $error->kind);
            self::assertStringContainsString('target memory in Brain before retrying', $error->getMessage());
        }
    }

    public function testRememberReportsKnownConflictOrMissingReceipt(): void
    {
        foreach ([
            [['actionId' => null, 'userErrors' => [['code' => 'CHANGED_MEANWHILE']]], 'conflict'],
            [['actionId' => null, 'userErrors' => [['code' => 'MEMORY_DELETED']]], 'not_found'],
            [['actionId' => null, 'userErrors' => []], 'uncertain'],
        ] as [$payload, $kind]) {
            $gateway = $this->createMock(Gateway::class);
            $gateway->expects(self::once())->method('execute')->willReturn(['addBrainNote' => $payload]);
            try {
                (new Remember())->run($gateway, ['memoryId' => self::MEMORY, 'text' => 'Fixture note']);
                self::fail('Unexpected write confirmation.');
            } catch (ToolError $error) {
                self::assertSame($kind, $error->kind);
            }
        }
    }

    private function memory(array $changes): array
    {
        return $changes + [
            'id' => self::MEMORY,
            'mind' => 'OWNER',
            'kind' => 'TOPIC',
            'title' => 'Fixture bicycle',
            'deletedAt' => null,
        ];
    }
}
