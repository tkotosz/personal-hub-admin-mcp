<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChangeLap\ChangeLap as ChangeLapUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ChangeLap implements Tool
{
    public function name(): string
    {
        return 'change_lap';
    }

    public function description(): string
    {
        return 'Change what is known of a lap around a lake, only as the owner says; what is left out stays. isLap '
            . 'false: it was none. It no longer counts, its rides are not taken for a lap again, and it is kept in '
            . 'leftOut; isLap true brings it back. title names it, such as a lap of several days; null gives it the '
            . 'name of its first ride again. notFastestBecause says why its time is not to count as the fastest, '
            . 'such as a part that was not recorded: the lap itself still counts; null lets it be the fastest again. '
            . 'The title and the reason are public while the lake is on the public site. The answer has the lake '
            . 'with its laps. The photos of a lap are chosen by the owner, in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'lakeId' => LakeSchema::lakeId(),
                'lapId' => InventorySchema::text('The id of the lap, from laps or leftOut of list_lakes.'),
                'isLap' => ['type' => 'boolean'],
                'title' => LakeSchema::textOrNone('Such as Three days around Mirror Lake.'),
                'notFastestBecause' => LakeSchema::textOrNone('One short sentence, for visitors to read as well.'),
            ],
            'required' => ['lakeId', 'lapId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['lake' => LakeSchema::whole()]);
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'ChangeLap';
    }

    public function useCase(): string
    {
        return ChangeLapUseCase::class;
    }
}
