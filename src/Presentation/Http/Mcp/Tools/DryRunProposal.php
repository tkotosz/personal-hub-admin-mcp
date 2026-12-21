<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\DryRunProposal\DryRunProposal as DryRunProposalUseCase;
use App\Application\Shared\MemoryFields;
use App\Presentation\Http\Mcp\Tool;

final class DryRunProposal implements Tool
{
    public function name(): string
    {
        return 'dry_run_proposal';
    }

    public function description(): string
    {
        return 'Ask what the Brain\'s intake would decide now for a record a hub service might propose: keep it as a '
            . 'new memory,'
            . ' update one, forget it, mark one gone, or hold it for review, with the reasons and the choices a held '
            . 'one would'
            . ' have. Nothing is written. Supply the service, the record\'s ID there, its kind and the record\'s own '
            . 'fields'
            . ' (title, sender and subject for a mail go in properties and smallCopy).';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'service' => BrainSchema::service(),
                'recordId' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
                'kind' => ['type' => 'string', 'enum' => MemoryFields::KINDS],
                'change' => ['type' => 'string', 'enum' => ['OBSERVED', 'DELETED'], 'default' => 'OBSERVED'],
                'proposalId' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'default' => 'dry-run'],
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_TITLE],
                'happenedFrom' => BrainSchema::moment('When the record happened.'),
                'happenedTo' => BrainSchema::moment('When it ended.'),
                'properties' => ['type' => 'object', 'minProperties' => 1, 'description' => 'The kind\'s properties '
                    . '(a mail\'s from, to, labels).'],
                'smallCopy' => ['type' => 'object', 'minProperties' => 1, 'description' => 'What the reference keeps '
                    . 'of the record (a mail\'s subject and sender).'],
                'aliases' => BrainSchema::aliases('Other names of the record.'),
                'evidence' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 4000],
            ],
            'required' => ['service', 'recordId', 'kind'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'outcome' => ['type' => 'string'],
                'reasons' => ['type' => 'array', 'items' => ['type' => 'string']],
                'memoryId' => ['type' => ['string', 'null']],
                'choices' => ['type' => 'array', 'items' => BrainSchema::choice()],
            ],
            'required' => ['outcome'],
        ];
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'DryRunProposal';
    }

    public function useCase(): string
    {
        return DryRunProposalUseCase::class;
    }
}
