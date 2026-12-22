<?php

declare(strict_types=1);

namespace App\Application\MoveFile\Component;

use App\Application\Shared\Files\FileAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class SaveMove
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $files = FileAnswer::files();
        $file = $files->changed($this->gateway->execute('MoveFile', $input->data), 'moveFile', 'file');
        if ($file instanceof Problem) {
            return $file;
        }
        $id = $file['id'] ?? null;
        $path = $file['path'] ?? null;
        $name = $file['name'] ?? null;

        return is_string($id) && is_string($path) && is_string($name)
            ? new Reply(['file' => [
                'id' => $id,
                'name' => $name,
                'path' => $path,
                'adminPath' => FileAnswer::adminPath($id, $path),
            ]])
            : $files->uncertain();
    }
}
