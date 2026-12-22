<?php

declare(strict_types=1);

namespace App\Application\AttachFile\Data;

final readonly class FileToAttach
{
    /** @param array<string, int|string> $file what the record keeps of it: its ID, path, name, type and size */
    public function __construct(public Attachment $attachment, public array $file)
    {
    }
}
