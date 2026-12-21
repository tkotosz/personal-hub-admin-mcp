<?php

declare(strict_types=1);

namespace App\Application\RemoveFilterRule\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\Intake;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class DeleteRule
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $removed = BrainPayload::read(
            $this->gateway->execute('RemoveFilterRule', ['input' => $input->data]),
            'removeBrainFilterRule',
            true,
        );
        if ($removed instanceof Problem) {
            return $removed;
        }
        $rule = Intake::optional($removed['rule'] ?? null, false);
        if ($rule === null || !is_string($removed['actionId'] ?? null)) {
            return BrainPayload::unconfirmed(true);
        }

        return new Reply(['rule' => $rule, 'actionId' => $removed['actionId'], 'settled' => $removed['settled'] ?? 0]);
    }
}
