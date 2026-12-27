<?php

declare(strict_types=1);

namespace App\Application\EndShare\Component;

use App\Application\Shared\Links\LinkAnswer;
use App\Application\Shared\Links\WorkingLinks;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class EndLink
{
    public function __construct(private Gateway $gateway, private WorkingLinks $links)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $link = $input->data['link'] ?? null;
        $share = $this->links->find(is_string($link) ? $link : '');
        if ($share instanceof Problem) {
            return $share;
        }
        $ended = LinkAnswer::shares()->changed(
            $this->gateway->execute('EndShare', ['id' => $share['id'] ?? null]),
            'revokeShare',
            'share',
        );
        if ($ended instanceof Problem) {
            return $ended;
        }
        $row = LinkAnswer::row($ended);

        return $row === null || !is_string($ended['revokedAt'] ?? null)
            ? LinkAnswer::shares()->uncertain()
            : new Reply([
                'receipt' => 'The link no longer works, for good. The file stays in the hub.',
                'link' => $row + ['adminPath' => LinkAnswer::ADMIN_PATH],
            ]);
    }
}
