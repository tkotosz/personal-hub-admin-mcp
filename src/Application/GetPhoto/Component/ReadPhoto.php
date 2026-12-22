<?php

declare(strict_types=1);

namespace App\Application\GetPhoto\Component;

use App\Application\Shared\Photos\PhotoRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The photo asked for. Its picture goes beside the facts, not among them. */
final readonly class ReadPhoto
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('GetPhoto', $input->data);
        if ($result instanceof Problem) {
            return $result;
        }
        $photo = $result->data['photo'] ?? null;
        if (!is_array($photo)) {
            return array_key_exists('photo', $result->data) && $photo === null
                ? new Problem('not_found', 'No such photo. Find its ID with find_photos.')
                : PhotoRows::unavailable();
        }
        $thumbnail = $photo['thumbnail'] ?? null;
        $picture = is_string($thumbnail) && $thumbnail !== '' ? $thumbnail : null;

        return new Reply(
            ['photo' => PhotoRows::wholePhoto($photo) + ['pictureShown' => $picture !== null]],
            $picture,
        );
    }
}
