<?php

declare(strict_types=1);

namespace App\Application\ListLakes\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Lakes\LakeAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The list of lakes, each with the sums of its laps; or the one asked for, with every lap. */
final readonly class ReadLakes
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('ListLakes', $input->data);
        if (($input->data['whole'] ?? null) === true) {
            $lake = LakeAnswer::trips()->one($result, 'lake');

            return $lake instanceof Problem ? $lake : new Reply(['list' => null, 'lake' => LakeAnswer::whole($lake)]);
        }
        if ($result instanceof Problem) {
            return $result;
        }
        $list = is_array($result->data['lakes'] ?? null) ? $result->data['lakes'] : [];
        $lakes = InventoryAnswer::rows($list['lakes'] ?? null);

        return $lakes === null ? LakeAnswer::trips()->unavailable() : new Reply([
            'list' => Fields::only($list, ['title', 'text', 'isOnSite']) + [
                'adminPath' => '/lakes',
                'lakes' => array_map(LakeAnswer::short(...), $lakes),
            ],
            'lake' => null,
        ]);
    }
}
