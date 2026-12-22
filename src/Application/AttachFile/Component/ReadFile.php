<?php

declare(strict_types=1);

namespace App\Application\AttachFile\Component;

use App\Application\AttachFile\Data\Attachment;
use App\Application\AttachFile\Data\FileToAttach;
use App\Application\Shared\Files\FileAnswer;
use App\Application\Shared\Files\FileInput;
use App\Domain\Gateway;
use App\Domain\Problem;

/** The file as it is now. The record keeps its path, so one that still has to move is not attached yet. */
final readonly class ReadFile
{
    /** The largest size a record can keep. */
    private const int MAX_SIZE = 2_147_483_647;

    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Attachment $attachment): FileToAttach|Problem
    {
        $files = FileAnswer::files();
        $file = $files->one($this->gateway->execute('ReadFile', ['id' => $attachment->fileId]), 'file');
        if ($file instanceof Problem) {
            return $file;
        }
        $path = $file['path'] ?? null;
        $name = $file['name'] ?? null;
        if (!is_string($path) || !is_string($name)) {
            return $files->unavailable();
        }
        if (($file['deletedAt'] ?? null) !== null) {
            return new Problem('conflict', 'Nothing was attached: this file is deleted. The owner can restore it in '
                . 'Admin.');
        }
        if (str_starts_with($path, FileInput::INBOX)) {
            return new Problem('conflict', 'Nothing was attached: this file is still in the inbox. Put it where it '
                . 'belongs with move_file first, then attach it.');
        }
        $known = ['fileId' => $attachment->fileId, 'path' => $path, 'name' => $name];
        if (is_string($file['mediaType'] ?? null)) {
            $known['mediaType'] = $file['mediaType'];
        }
        $size = $file['size'] ?? null;
        if ((is_int($size) || is_float($size)) && $size <= self::MAX_SIZE) {
            $known['size'] = (int) $size;
        }

        return new FileToAttach($attachment, $known);
    }
}
