<?php

declare(strict_types=1);

namespace App\Infrastructure;

use RuntimeException;

use function Safe\file_get_contents;
use function Safe\json_decode;

/** Registered documents from the immutable, schema-checked build artifact. */
final readonly class Operations
{
    public function __construct(private string $manifest)
    {
    }

    /** @return array<string,string> */
    public function documents(): array
    {
        $data = json_decode(file_get_contents($this->manifest), true);
        if (!is_array($data) || ($data['version'] ?? null) !== 1 || !is_array($data['operations'] ?? null)) {
            throw new RuntimeException('Invalid manifest');
        }
        $documents = [];
        foreach ($data['operations'] as $id => $text) {
            if (!is_string($text) || $id !== 'sha256:' . hash('sha256', $text)) {
                throw new RuntimeException('Bad operation ID');
            }
            $documents[$id] = $text;
        }
        return $documents;
    }

    public static function document(string $operation): string
    {
        if (!ctype_alnum($operation)) {
            throw new RuntimeException('Invalid operation name');
        }
        return file_get_contents(dirname(__DIR__, 2) . '/operations/' . $operation . '.graphql');
    }
}
