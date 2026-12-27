<?php

declare(strict_types=1);

namespace App\Application\SharePage\Component;

use App\Application\Shared\Links\LinkAnswer;
use App\Application\Shared\Links\WorkingLinks;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** A new link that opens the file as a page, or the new file behind the page's link there is. */
final readonly class PublishPage
{
    public function __construct(private Gateway $gateway, private WorkingLinks $links)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $link = $input->data['replaces'] ?? null;
        if (is_string($link)) {
            return $this->replace($link, $input->data['fileId']);
        }
        $made = $this->gateway->execute('SharePage', $input->data);

        return self::published(
            LinkAnswer::shares()->changed($made, 'createShare', 'share'),
            'The page is public: anyone with the link sees it until it ends. It was sent to nobody.',
        );
    }

    private function replace(string $link, mixed $fileId): Reply|Problem
    {
        $share = $this->links->find($link);
        if ($share instanceof Problem) {
            return $share;
        }
        if (($share['asPage'] ?? null) !== true) {
            return new Problem('conflict', 'That link downloads its file, it does not open as a page. Nothing was '
                . 'changed. Make a new link for the page, without replaces.');
        }

        return self::published(
            LinkAnswer::shares()->changed(
                $this->gateway->execute('MoveShare', ['id' => $share['id'] ?? null, 'fileId' => $fileId]),
                'updateShare',
                'share',
            ),
            'The same link shows the new version now. The earlier file stays in the hub.',
        );
    }

    /** @param array<mixed>|Problem $share */
    private static function published(array|Problem $share, string $receipt): Reply|Problem
    {
        if ($share instanceof Problem) {
            return $share;
        }
        $row = LinkAnswer::row($share);
        $ends = $share['expiresAt'] ?? null;

        return $row === null || ($share['asPage'] ?? null) !== true
            ? LinkAnswer::shares()->uncertain()
            : new Reply(['receipt' => $receipt, 'link' => $row + [
                'expiresAt' => is_string($ends) ? $ends : null,
                'adminPath' => LinkAnswer::ADMIN_PATH,
            ]]);
    }
}
