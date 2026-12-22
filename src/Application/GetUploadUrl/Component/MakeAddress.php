<?php

declare(strict_types=1);

namespace App\Application\GetUploadUrl\Component;

use App\Application\Shared\ServiceAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** Whoever has the address can use it, so it is in the answer only: no problem ever names it. */
final readonly class MakeAddress
{
    private const string NO_ADDRESS = 'No address came back. Ask for a new one: an unused one expires by itself.';

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $files = new ServiceAnswer('files', '', [
            'NOT_CONFIGURED' => ['unavailable', 'Ask the owner to upload the file in Admin: /browse?path=inbox&upload'],
        ]);
        $upload = $files->changed(
            $this->gateway->execute('GetUploadUrl', $input->data),
            'createUploadUrl',
            'upload',
        );
        if ($upload instanceof Problem) {
            return $upload->kind === 'uncertain' ? new Problem('unavailable', self::NO_ADDRESS) : $upload;
        }
        $answer = [];
        foreach (['url', 'path', 'expiresAt'] as $name) {
            if (!is_string($upload[$name] ?? null)) {
                return new Problem('unavailable', self::NO_ADDRESS);
            }
            $answer[$name] = $upload[$name];
        }

        return new Reply($answer);
    }
}
