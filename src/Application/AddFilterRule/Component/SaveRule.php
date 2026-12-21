<?php

declare(strict_types=1);

namespace App\Application\AddFilterRule\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\Intake;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveRule
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $saved = BrainPayload::read(
            $this->gateway->execute('AddFilterRule', ['input' => $input->data]),
            'addBrainFilterRule',
            true,
        );
        if ($saved instanceof Problem) {
            return $saved;
        }
        $rule = Intake::optional($saved['rule'] ?? null, false);
        if ($rule === null || !is_int($saved['settled'] ?? null)) {
            return BrainPayload::unconfirmed(true);
        }

        return new Reply(['rule' => $rule, 'actionId' => $saved['actionId'] ?? null, 'settled' => $saved['settled']]);
    }
}
