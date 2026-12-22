<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ReadSkill\Component\FindSkill;
use App\Application\ReadSkill\ReadSkill as ReadSkillUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ReadSkill implements Tool
{
    public function name(): string
    {
        return 'read_skill';
    }

    public function description(): string
    {
        return 'Read one skill in full, by the name load_mind lists, before doing its work. Follow skill: the text the '
            . 'owner approved. It is null when the owner never approved one: then there is nothing to follow. '
            . 'notApproved is a version that still waits for the owner: do not follow it, only base a further '
            . 'change (save_guidance) on it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => FindSkill::MAX_NAME],
            ],
            'required' => ['name'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => BrainSchema::memoryId(),
                'approvedAt' => ['type' => ['string', 'null']],
                'skill' => ['anyOf' => [BrainSchema::guidanceText(), ['type' => 'null']]],
                'notApproved' => ['anyOf' => [BrainSchema::guidanceText(), ['type' => 'null']]],
            ],
            'required' => ['memoryId', 'approvedAt', 'skill', 'notApproved'],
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
        return 'ReadSkill';
    }

    public function useCase(): string
    {
        return ReadSkillUseCase::class;
    }
}
