<?php

declare(strict_types=1);

namespace App\Application\FindPhotos\Component;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Application\Shared\Photos\PhotoRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The page of photos, the latest taken first. */
final readonly class ReadPhotos
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('FindPhotos', $input->data);
        if ($result instanceof Problem) {
            return $result;
        }
        $page = InventoryAnswer::page($result, 'photos');

        return $page instanceof Problem ? PhotoRows::unavailable() : new Reply([
            'photos' => array_map(PhotoRows::photo(...), $page['nodes']),
            'totalCount' => $page['totalCount'],
            'nextCursor' => $page['nextCursor'],
        ]);
    }
}
